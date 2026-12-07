<?php

namespace App\Services;

use App\Models\DesignerStat;
use App\Models\Order;
use App\Models\OrderSplit;
use App\Models\Review;

class DesignerStatService
{
    /**
     * Hitung ulang total_orders dan completed_orders milik designer.
     */
    public function syncOrderStats(?string $designerId): void
    {
        if (!$designerId) {
            return;
        }

        $totalOrders = Order::where('designer_id', $designerId)->count();
        $completedOrders = Order::where('designer_id', $designerId)
            ->where('status', Order::STATUS_COMPLETED)
            ->count();

        DesignerStat::updateOrCreate(
            ['designer_id' => $designerId],
            [
                'total_orders'     => $totalOrders,
                'completed_orders' => $completedOrders,
            ]
        );
    }

    /**
     * Sinkronkan seluruh statistik (order, rating, earning) untuk satu designer.
     */
    public function syncAllForDesigner(string $designerId): void
    {
        $totalOrders = Order::where('designer_id', $designerId)->count();
        $completedOrders = Order::where('designer_id', $designerId)
            ->where('status', Order::STATUS_COMPLETED)
            ->count();
        $avgRating = Review::where('designer_id', $designerId)->avg('rating') ?? 0;
        $totalEarning = OrderSplit::where('designer_id', $designerId)->sum('designer_earning');

        DesignerStat::updateOrCreate(
            ['designer_id' => $designerId],
            [
                'total_orders'     => $totalOrders,
                'completed_orders' => $completedOrders,
                'average_rating'   => round((float) $avgRating, 2),
                'total_earning'    => $totalEarning,
            ]
        );
    }
}
