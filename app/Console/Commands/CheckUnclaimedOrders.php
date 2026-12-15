<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckUnclaimedOrders extends Command
{
    protected $signature = 'orders:check-unclaimed';

    protected $description = 'Eskalasi order waiting_designer yang mendekati atau melewati deadline';

    public function handle(): int
    {
        // 1. Order waiting_designer dengan deadline <= 3 hari lagi (belum urgent) -> tandai urgent & notif semua designer available
        $nearDeadlineOrders = Order::where('status', Order::STATUS_WAITING_DESIGNER)
            ->whereNull('designer_id')
            ->whereNotNull('deadline')
            ->where('deadline', '>=', now())
            ->where('deadline', '<=', now()->addDays(3))
            ->where('is_urgent', false)
            ->get();

        $availableDesigners = collect();
        if ($nearDeadlineOrders->isNotEmpty()) {
            $availableDesigners = User::where('role', User::ROLE_DESIGNER)
                ->where(function ($q) {
                    $q->whereDoesntHave('designerStats')
                        ->orWhereHas('designerStats', function ($q2) {
                            $q2->where('availability_status', 'available')
                                ->where(function ($q3) {
                                    $q3->whereNull('suspended_until')
                                        ->orWhere('suspended_until', '<=', now());
                                });
                        });
                })
                ->get();
        }

        $urgentCount = 0;
        foreach ($nearDeadlineOrders as $order) {
            DB::transaction(function () use ($order, $availableDesigners) {
                $order->update(['is_urgent' => true]);

                OrderLog::create([
                    'order_id' => $order->id,
                    'actor_id' => null,
                    'action'   => 'order_urgent_escalated',
                    'status'   => $order->status,
                    'note'     => 'Order ditandai urgent karena mendekati deadline (<= 3 hari) dan belum diambil designer.',
                ]);

                foreach ($availableDesigners as $designer) {
                    Notification::create([
                        'user_id' => $designer->id,
                        'type'    => Notification::TYPE_NEW_ORDER ?? 'new_order',
                        'title'   => 'Order Urgent Tersedia',
                        'body'    => "Order {$order->order_code} mendekati deadline dan membutuhkan designer segera.",
                        'data'    => [
                            'order_id' => $order->id,
                            'url'      => route('designer.job-pool.show', $order->id),
                        ],
                    ]);
                }
            });
            $urgentCount++;
        }

        // 2. Order waiting_designer yang sudah lewat deadline -> pindah ke waiting_customer_decision
        $expiredOrders = Order::where('status', Order::STATUS_WAITING_DESIGNER)
            ->whereNull('designer_id')
            ->whereNotNull('deadline')
            ->where('deadline', '<', now())
            ->get();

        $admins = $expiredOrders->isNotEmpty()
            ? User::where('role', User::ROLE_ADMIN)->get()
            : collect();

        $expiredCount = 0;
        foreach ($expiredOrders as $order) {
            DB::transaction(function () use ($order, $admins) {
                $originalDeadline = $order->original_deadline ?? $order->deadline;

                $order->update([
                    'status'                 => Order::STATUS_WAITING_CUSTOMER_DECISION,
                    'is_urgent'              => true,
                    'cannot_continue_reason' => 'Tidak ada designer yang mengambil order hingga batas deadline.',
                    'cannot_continue_at'     => now(),
                    'original_deadline'      => $originalDeadline,
                    'deadline'               => $originalDeadline->copy()->addDays(Order::REASSIGN_DEADLINE_DAYS),
                ]);

                OrderLog::create([
                    'order_id' => $order->id,
                    'actor_id' => null,
                    'action'   => 'unclaimed_expired',
                    'status'   => Order::STATUS_WAITING_CUSTOMER_DECISION,
                    'note'     => 'Order tidak diambil designer hingga deadline. Menunggu keputusan customer (refund atau lanjutkan).',
                ]);

                Notification::create([
                    'user_id' => $order->customer_id,
                    'type'    => Notification::TYPE_CUSTOMER_DECISION ?? 'customer_decision',
                    'title'   => 'Menunggu Keputusan Anda',
                    'body'    => "Order {$order->order_code} belum diambil designer hingga deadline. Silakan pilih lanjutkan dengan perpanjangan deadline atau ajukan refund.",
                    'data'    => [
                        'order_id' => $order->id,
                        'url'      => route('customer.pesanan.show', $order->id),
                    ],
                ]);

                foreach ($admins as $admin) {
                    Notification::create([
                        'user_id' => $admin->id,
                        'type'    => Notification::TYPE_CUSTOMER_DECISION ?? 'customer_decision',
                        'title'   => 'Order Tidak Terambil Lewat Deadline',
                        'body'    => "Order {$order->order_code} melewati deadline tanpa designer dan dialihkan ke waiting_customer_decision.",
                        'data'    => [
                            'order_id' => $order->id,
                            'url'      => route('admin.monitoring.detail', $order->id),
                        ],
                    ]);
                }
            });
            $expiredCount++;
        }

        $this->info("Order ditandai urgent: {$urgentCount}, Order dialihkan ke keputusan customer: {$expiredCount}.");

        return self::SUCCESS;
    }
}
