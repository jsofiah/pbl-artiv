<?php

namespace App\Console\Commands;

use App\Models\Deliverable;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\OrderSplit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckCustomerTimeouts extends Command
{
    protected $signature = 'orders:check-customer-timeouts';

    protected $description = 'Auto-approve deliverable > 72 jam dan eskalasi keputusan customer > 72 jam';

    public function handle(): int
    {
        // 1. Auto-approve deliverable_sent > 72 jam tanpa respon customer
        $deliverableOrders = Order::where('status', Order::STATUS_DELIVERABLE_SENT)
            ->where('updated_at', '<=', now()->subHours(72))
            ->get();

        $autoApprovedCount = 0;
        foreach ($deliverableOrders as $order) {
            DB::transaction(function () use ($order) {
                $pendingDeliverable = Deliverable::where('order_id', $order->id)
                    ->where('status', 'pending')
                    ->latest()
                    ->first();

                if ($pendingDeliverable) {
                    $pendingDeliverable->update([
                        'status'      => 'approved',
                        'approved_at' => now(),
                    ]);
                }

                $order->update([
                    'status'       => Order::STATUS_COMPLETED,
                    'completed_at' => now(),
                ]);

                OrderLog::create([
                    'order_id' => $order->id,
                    'actor_id' => null,
                    'action'   => 'deliverable_auto_approved',
                    'status'   => Order::STATUS_COMPLETED,
                    'note'     => 'Deliverable disetujui otomatis karena customer tidak merespon lebih dari 72 jam.',
                ]);

                if ($order->designer_id && !$order->split()->exists()) {
                    $grossAmount = (float) $order->total_price;
                    $isReassignment = $order->reassign_count > 0;
                    $splitType = $isReassignment
                        ? OrderSplit::TYPE_REASSIGNMENT
                        : OrderSplit::TYPE_NORMAL;
                    $commissionRate = $isReassignment
                        ? OrderSplit::COMMISSION_REASSIGNMENT
                        : OrderSplit::COMMISSION_NORMAL;
                    $commissionAmount = round($grossAmount * $commissionRate / 100, 2);
                    $designerEarning = round($grossAmount - $commissionAmount, 2);

                    OrderSplit::create([
                        'order_id'          => $order->id,
                        'designer_id'       => $order->designer_id,
                        'split_type'        => $splitType,
                        'commission_rate'   => $commissionRate,
                        'gross_amount'      => $grossAmount,
                        'commission_amount' => $commissionAmount,
                        'designer_earning'  => $designerEarning,
                    ]);
                }

                if ($order->designer_id) {
                    Notification::create([
                        'user_id' => $order->designer_id,
                        'type'    => 'order_completed',
                        'title'   => 'Pesanan Disetujui Otomatis',
                        'body'    => "Order {$order->order_code} disetujui otomatis setelah 72 jam tanpa respon customer.",
                        'data'    => [
                            'order_id' => $order->id,
                            'url'      => route('designer.riwayat.show', $order->id),
                        ],
                    ]);
                }
            });
            $autoApprovedCount++;
        }

        // 2. Eskalasi waiting_customer_decision > 72 jam tanpa respon
        $decisionOrders = Order::where('status', Order::STATUS_WAITING_CUSTOMER_DECISION)
            ->whereNotNull('cannot_continue_at')
            ->where('cannot_continue_at', '<=', now()->subHours(72))
            ->whereDoesntHave('logs', function ($q) {
                $q->where('action', 'customer_decision_timeout_escalated');
            })
            ->get();

        $admins = $decisionOrders->isNotEmpty()
            ? User::where('role', User::ROLE_ADMIN)->get()
            : collect();

        $escalatedCount = 0;
        foreach ($decisionOrders as $order) {
            DB::transaction(function () use ($order, $admins) {
                OrderLog::create([
                    'order_id' => $order->id,
                    'actor_id' => null,
                    'action'   => 'customer_decision_timeout_escalated',
                    'status'   => $order->status,
                    'note'     => 'Customer belum memberikan keputusan > 72 jam. Dieskalasi ke Admin.',
                ]);

                Notification::create([
                    'user_id' => $order->customer_id,
                    'type'    => Notification::TYPE_CUSTOMER_DECISION ?? 'customer_decision',
                    'title'   => 'Pengingat Keputusan Pesanan',
                    'body'    => "Order {$order->order_code} masih menunggu keputusan Anda (lanjutkan atau ajukan refund).",
                    'data'    => [
                        'order_id' => $order->id,
                        'url'      => route('customer.pesanan.show', $order->id),
                    ],
                ]);

                foreach ($admins as $admin) {
                    Notification::create([
                        'user_id' => $admin->id,
                        'type'    => Notification::TYPE_CUSTOMER_DECISION ?? 'customer_decision',
                        'title'   => 'Customer Belum Merespon > 72 Jam',
                        'body'    => "Order {$order->order_code} menunggu keputusan customer > 72 jam. Silakan hubungi customer.",
                        'data'    => [
                            'order_id' => $order->id,
                            'url'      => route('admin.monitoring.detail', $order->id),
                        ],
                    ]);
                }
            });
            $escalatedCount++;
        }

        $this->info("Deliverable auto-approved: {$autoApprovedCount}, Keputusan customer dieskalasi: {$escalatedCount}.");

        return self::SUCCESS;
    }
}
