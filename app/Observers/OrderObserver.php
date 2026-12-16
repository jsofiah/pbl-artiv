<?php

namespace App\Observers;

use App\Http\Controllers\Customer\BerandaController;
use App\Models\Notification;
use App\Models\Order;
use App\Services\DesignerStatService;
use App\Services\NotificationService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class OrderObserver implements ShouldHandleEventsAfterCommit
{
    public function created(Order $order): void
    {
        BerandaController::forgetHomeCache();

        if ($order->designer_id) {
            app(DesignerStatService::class)->syncOrderStats($order->designer_id);
        }
    }

    public function updated(Order $order): void
    {
        if ($order->wasChanged('status')) {
            $statusBerpengaruh = [
                Order::STATUS_CANCELLED,
                Order::STATUS_REFUNDED,
            ];

            if (in_array($order->status, $statusBerpengaruh, true)
                || in_array($order->getOriginal('status'), $statusBerpengaruh, true)) {
                BerandaController::forgetHomeCache();
            }
        }

        $statService = app(DesignerStatService::class);

        if ($order->wasChanged('designer_id')) {
            $statService->syncOrderStats($order->getOriginal('designer_id'));
            $statService->syncOrderStats($order->designer_id);
        } elseif ($order->wasChanged('status') && $order->designer_id) {
            $statService->syncOrderStats($order->designer_id);
        }

        $service = app(NotificationService::class);

        if ($order->wasChanged('designer_id') && $order->designer_id) {
            $service->orderTaken($order);
        }

        if (!$order->wasChanged('status')) {
            return;
        }

        match ($order->status) {
            Order::STATUS_WAITING_DESIGNER => $order->designer_id ? null : $service->newOrderAvailable($order),

            Order::STATUS_COMPLETED        => $service->orderCompleted($order),

            Order::STATUS_REVISION_NEEDED  => $service->revisionRequested($order),

            Order::STATUS_WAITING_CUSTOMER_DECISION => $service->systemActivity(
                Notification::TYPE_CANNOT_CONTINUE,
                'Designer tidak dapat melanjutkan',
                "Pesanan {$order->order_code} menunggu keputusan customer.",
                ['order_id' => $order->id, 'url' => route('admin.monitoring.detail', $order->id)]
            ),

            Order::STATUS_CANCELLED        => $service->systemActivity(
                Notification::TYPE_SYSTEM,
                'Pesanan dibatalkan',
                "Pesanan {$order->order_code} dibatalkan.",
                ['order_id' => $order->id, 'url' => route('admin.monitoring.detail', $order->id)]
            ),

            default => null,
        };
    }

    public function deleted(Order $order): void
    {
        BerandaController::forgetHomeCache();

        if ($order->designer_id) {
            app(DesignerStatService::class)->syncOrderStats($order->designer_id);
        }
    }
}