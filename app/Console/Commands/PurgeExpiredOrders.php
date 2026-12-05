<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Services\R2StorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurgeExpiredOrders extends Command
{
    protected $signature = 'orders:purge-expired
                            {--hours=24 : Threshold jam untuk dianggap expired}
                            {--dry-run : Tampilkan saja tanpa eksekusi}';

    protected $description = 'Hapus order yang belum dibayar sama sekali melewati batas waktu';

    public function __construct(protected R2StorageService $r2Storage)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $hours  = (int) $this->option('hours');
        $dryRun = (bool) $this->option('dry-run');

        // Query: order lama (> X jam) yang TIDAK ADA payment record sama sekali.
        // Order dengan payment pending (customer sudah upload bukti, tunggu admin ACC)
        // TIDAK akan terkena — admin masih bisa verifikasi.
        $query = Order::query()
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED])
            ->where('created_at', '<=', now()->subHours($hours))
            ->whereDoesntHave('payments');

        $count = $query->count();

        if ($count === 0) {
            $this->info("✅ Tidak ada order expired (> {$hours} jam, tanpa payment).");
            return Command::SUCCESS;
        }

        $this->info("Ditemukan {$count} order expired (> {$hours} jam, tanpa payment).");

        // Mode preview
        if ($dryRun) {
            $this->table(
                ['Kode Order', 'Status', 'Dibuat', 'Referensi'],
                $query->withCount('references')
                    ->get()
                    ->map(fn($o) => [
                        $o->order_code,
                        $o->status,
                        $o->created_at->format('Y-m-d H:i'),
                        $o->references_count . ' file',
                    ])
            );
            $this->warn('🔍 DRY-RUN: tidak ada data yang dihapus.');
            return Command::SUCCESS;
        }

        $deleted = 0;
        $failed  = 0;

        // Ambil data dulu (outside transaction) untuk cleanup R2
        $orders = $query->with(['references', 'deliverables', 'payments'])->get();

        foreach ($orders as $order) {
            try {
                // Cleanup file R2 dulu (di luar transaction, karena operasi HTTP)
                $this->cleanupR2Files($order);

                // Hapus semua data dalam transaction
                DB::transaction(function () use ($order) {
                    // 1. Relasi child (yang biasanya kosong untuk order belum bayar)
                    $order->references()->delete();
                    $order->deliverables()->delete();
                    $order->payments()->delete();
                    $order->logs()->delete();
                    $order->review()?->delete();
                    $order->refund()?->delete();
                    $order->split()?->delete();

                    // 2. Conversation — perlu hapus messages juga
                    if ($conversation = $order->conversation) {
                        $conversation->messages()->delete();
                        $conversation->delete();
                    }

                    // 3. Hapus activity logs yang refer ke order (pakai target_type/target_id)
                    ActivityLog::where('target_type', 'order')
                        ->where('target_id', $order->id)
                        ->delete();

                    // 4. Hapus notifikasi terkait order.
                    //    data adalah kolom JSON — pakai data::text LIKE biar aman untuk jsonb maupun text
                    //    (filter user_id sebagai safety tambahan)
                    Notification::where('user_id', $order->customer_id)
                        ->whereRaw("data::text LIKE ?", ['%' . $order->id . '%'])
                        ->delete();

                    $affected = DB::table('orders')->where('id', $order->id)->delete();
                    if ($affected === 0) {
                        throw new \RuntimeException("DELETE affected 0 rows untuk {$order->order_code}");
                    }
                });

                $deleted++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error("Gagal hapus order {$order->order_code}: {$e->getMessage()}");
                $this->error("❌ Gagal: {$order->order_code} — {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("✅ Berhasil hapus {$deleted} order.");
        if ($failed > 0) {
            $this->warn("⚠️  {$failed} order gagal dihapus. Cek log untuk detail.");
        }
        Log::info("Purge expired orders: {$deleted} dihapus, {$failed} gagal.");

        return Command::SUCCESS;
    }

    /**
     * Hapus file di R2 agar tidak orphan.
     * Sesuaikan nama kolom (file_url, proof_url, dst) dengan skema kamu.
     */
    protected function cleanupR2Files(Order $order): void
    {
        foreach ($order->references as $ref) {
            if ($ref->file_url) {
                try {
                    $this->r2Storage->delete($ref->file_url, R2StorageService::DISK_PRIVATE);
                } catch (\Throwable $e) {
                    Log::warning("Gagal hapus reference R2 ({$ref->file_url}): {$e->getMessage()}");
                }
            }
        }

        foreach ($order->deliverables as $deliv) {
            if ($deliv->file_url) {
                try {
                    $this->r2Storage->delete($deliv->file_url, R2StorageService::DISK_PRIVATE);
                } catch (\Throwable $e) {
                    Log::warning("Gagal hapus deliverable R2 ({$deliv->file_url}): {$e->getMessage()}");
                }
            }
        }

        foreach ($order->payments as $payment) {
            if ($payment->proof_url) {
                try {
                    $this->r2Storage->delete($payment->proof_url, R2StorageService::DISK_PRIVATE);
                } catch (\Throwable $e) {
                    Log::warning("Gagal hapus payment proof R2 ({$payment->proof_url}): {$e->getMessage()}");
                }
            }
        }
    }
}
