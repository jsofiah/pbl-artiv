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

    /**
     * Catat keterlambatan designer dan terapkan penalti (pengurangan kuota / suspend).
     */
    public function recordLateDelivery(string $designerId): DesignerStat
    {
        $stat = DesignerStat::firstOrCreate(
            ['designer_id' => $designerId],
            [
                'daily_order_limit'   => DesignerStat::DEFAULT_DAILY_LIMIT,
                'max_active_orders'   => DesignerStat::DEFAULT_MAX_ACTIVE,
                'availability_status' => DesignerStat::STATUS_AVAILABLE,
            ]
        );

        $stat->late_count = ($stat->late_count ?? 0) + 1;
        $stat->total_late_count = ($stat->total_late_count ?? 0) + 1;

        if ($stat->late_count >= DesignerStat::LATE_THRESHOLD_REDUCE) {
            $stat->daily_order_limit = DesignerStat::REDUCED_DAILY_LIMIT;
        }

        if ($stat->late_count >= DesignerStat::LATE_THRESHOLD_SUSPEND) {
            $stat->availability_status = DesignerStat::STATUS_SUSPENDED;
            $stat->suspended_until = now()->addDays(DesignerStat::SUSPEND_DURATION_DAYS);
            $stat->last_suspended_at = now();
            $stat->suspend_count = ($stat->suspend_count ?? 0) + 1;
            $stat->late_count = 0; // Reset siklus setelah suspend
        }

        $stat->save();

        return $stat;
    }

    /**
     * Pulihkan status suspend yang sudah berakhir dan kuota harian setelah 14 hari tanpa keterlambatan.
     */
    public function processSuspendAndQuotaRecovery(): array
    {
        $unsuspended = 0;
        $recovered = 0;

        $expiredSuspends = DesignerStat::where('availability_status', DesignerStat::STATUS_SUSPENDED)
            ->whereNotNull('suspended_until')
            ->where('suspended_until', '<=', now())
            ->get();

        foreach ($expiredSuspends as $stat) {
            $stat->update([
                'availability_status' => DesignerStat::STATUS_AVAILABLE,
                'suspended_until'     => null,
            ]);
            $unsuspended++;
        }

        $reducedStats = DesignerStat::where('daily_order_limit', '<', DesignerStat::DEFAULT_DAILY_LIMIT)
            ->where('availability_status', DesignerStat::STATUS_AVAILABLE)
            ->get();

        foreach ($reducedStats as $stat) {
            $hasRecentLate = Order::where('designer_id', $stat->designer_id)
                ->where('is_late', true)
                ->where('late_at', '>=', now()->subDays(14))
                ->exists();

            if (!$hasRecentLate) {
                $stat->update([
                    'daily_order_limit' => DesignerStat::DEFAULT_DAILY_LIMIT,
                    'late_count'          => 0,
                ]);
                $recovered++;
            }
        }

        return [
            'unsuspended' => $unsuspended,
            'recovered'   => $recovered,
        ];
    }
}
