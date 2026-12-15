<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderLog;
use App\Services\DesignerStatService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckLateOrders extends Command
{
    protected $signature = 'orders:check-late';

    protected $description = 'Deteksi order aktif yang melewati deadline, terapkan penalti designer, dan pulihkan suspend/kuota';

    public function handle(DesignerStatService $statService): int
    {
        $lateOrders = Order::whereIn('status', [
            Order::STATUS_IN_PROGRESS,
            Order::STATUS_REVISION_NEEDED,
        ])
            ->whereNotNull('designer_id')
            ->whereNotNull('deadline')
            ->where('deadline', '<', now())
            ->where('is_late', false)
            ->get();

        $markedCount = 0;

        foreach ($lateOrders as $order) {
            DB::transaction(function () use ($order, $statService) {
                $order->update([
                    'is_late' => true,
                    'late_at' => now(),
                ]);

                OrderLog::create([
                    'order_id' => $order->id,
                    'actor_id' => null,
                    'action'   => 'order_late',
                    'status'   => $order->status,
                    'note'     => 'Order melewati batas deadline.',
                ]);

                $stat = $statService->recordLateDelivery($order->designer_id);

                Notification::create([
                    'user_id' => $order->designer_id,
                    'type'    => 'order_late',
                    'title'   => 'Order Melewati Deadline',
                    'body'    => "Order {$order->order_code} telah melewati deadline. Total keterlambatan siklus ini: {$stat->late_count}.",
                    'data'    => [
                        'order_id' => $order->id,
                        'url'      => route('designer.pekerjaan.show', $order->id),
                    ],
                ]);

                Notification::create([
                    'user_id' => $order->customer_id,
                    'type'    => 'order_late',
                    'title'   => 'Pesanan Melewati Deadline',
                    'body'    => "Pesanan {$order->order_code} sedang mengalami keterlambatan dari designer.",
                    'data'    => [
                        'order_id' => $order->id,
                        'url'      => route('customer.pesanan.show', $order->id),
                    ],
                ]);
            });

            $markedCount++;
        }

        $recovery = $statService->processSuspendAndQuotaRecovery();

        $this->info("Order telat ditandai: {$markedCount}, Unsuspended: {$recovery['unsuspended']}, Kuota dipulihkan: {$recovery['recovered']}.");

        return self::SUCCESS;
    }
}
