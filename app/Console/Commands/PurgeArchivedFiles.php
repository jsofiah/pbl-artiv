<?php

namespace App\Console\Commands;

use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\Order;
use App\Models\OrderReference;
use App\Services\R2StorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PurgeArchivedFiles extends Command
{
    protected $signature = 'files:purge-archived
                            {--months=3 : Umur file (dalam bulan) sebelum dihapus}
                            {--dry-run : Tampilkan saja tanpa eksekusi}';

    protected $description = 'Hapus file fisik (R2 & DB) dari order yang sudah selesai > X bulan. Order & hasil desain approved tetap utuh.';

    public function __construct(protected R2StorageService $r2Service)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $months = (int) $this->option('months');
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subMonths($months);

        // 1. Cari ID Order yang sudah selesai/cancel/refund LEBIH DARI X BULAN
        $finishedOrderIds = Order::whereIn('status', [
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED,
                Order::STATUS_REFUNDED,
            ])
            ->where(function ($q) use ($cutoff) {
                $q->where('completed_at', '<=', $cutoff)
                  ->orWhere(function ($q2) use ($cutoff) {
                      $q2->whereNull('completed_at')->where('updated_at', '<=', $cutoff);
                  });
            })
            ->pluck('id');

        // 2. Query Referensi (tetap dihapus semua)
        $refQuery = OrderReference::whereIn('order_id', $finishedOrderIds)
            ->where('type', OrderReference::TYPE_FILE);

        // 3. Query Attachment: tetap hapus file chat & deliverable non-approved, kecualikan deliverable dengan status 'approved'
        $attQuery = MessageAttachment::whereHas('message', function ($m) use ($finishedOrderIds) {
            $m->whereIn('type', [Message::TYPE_FILE, Message::TYPE_DELIVERABLE])
              ->whereHas('conversation', fn ($c) => $c->whereIn('order_id', $finishedOrderIds))
              ->whereDoesntHave('deliverable', fn ($d) => $d->where('status', 'approved'));
        });

        $countRef = $refQuery->count();
        $countAtt = $attQuery->count();
        $total = $countRef + $countAtt;

        if ($total === 0) {
            $this->info("✅ Tidak ada file dari order yang selesai > {$months} bulan.");
            return Command::SUCCESS;
        }

        $this->info("Ditemukan {$total} file (Referensi: {$countRef}, Attachment: {$countAtt}) yang akan dihapus.");

        if ($dryRun) {
            $this->warn('🔍 DRY-RUN: tidak ada file yang dihapus.');
            return Command::SUCCESS;
        }

        $deleted = 0;
        $failed = 0;

        // 4. Proses Hapus Referensi
        foreach ($refQuery->cursor() as $ref) {
            try {
                $this->deleteFileAndRecord($ref, R2StorageService::DISK_PRIVATE);
                $deleted++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error("Gagal hapus referensi {$ref->id}: {$e->getMessage()}");
            }
        }

        // 5. Proses Hapus Attachment
        foreach ($attQuery->cursor() as $att) {
            try {
                $this->deleteFileAndRecord($att, R2StorageService::DISK_PRIVATE);
                $deleted++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error("Gagal hapus attachment {$att->id}: {$e->getMessage()}");
            }
        }

        $this->info("✅ Berhasil hapus {$deleted} file.");
        if ($failed > 0) {
            $this->warn("⚠️ {$failed} file gagal dihapus. Cek log.");
        }

        Log::info("Purge archived files: {$deleted} dihapus, {$failed} gagal.");
        return Command::SUCCESS;
    }

    protected function deleteFileAndRecord($model, string $disk): void
    {
        $cleanPath = ltrim($model->file_url ?? '', '/');
        if (preg_match('#^https?://[^/]+/(.+)$#', $cleanPath, $m)) {
            $cleanPath = $m[1];
        }

        if ($cleanPath) {
            if ($this->r2Service->existsPrivate($cleanPath)) {
                $this->r2Service->deletePrivate($cleanPath);
            }
        }

        $model->delete();
    }
}