<?php

namespace App\Console\Commands;

use App\Models\DesignerStat;
use App\Models\User;
use App\Services\DesignerStatService;
use Illuminate\Console\Command;

class CheckDesignerSuspends extends Command
{
    protected $signature = 'designer:check-suspends';

    protected $description = 'Cek ulang status suspend, late_count, dan kuota seluruh designer';

    public function handle(DesignerStatService $statService): int
    {
        $statService->processSuspendAndQuotaRecovery();

        $designers = User::where('role', User::ROLE_DESIGNER)
            ->with('designerStats')
            ->get();

        $rows = [];

        foreach ($designers as $designer) {
            $stat = $designer->designerStats;

            if (!$stat) {
                $rows[] = [$designer->name, 0, 0, DesignerStat::DEFAULT_DAILY_LIMIT, 'no_stat', '-'];
                continue;
            }

            if ($stat->late_count >= DesignerStat::LATE_THRESHOLD_SUSPEND && !$stat->isSuspended()) {
                $stat->update([
                    'availability_status' => DesignerStat::STATUS_SUSPENDED,
                    'suspended_until'     => now()->addDays(DesignerStat::SUSPEND_DURATION_DAYS),
                    'last_suspended_at'   => now(),
                    'suspend_count'       => ($stat->suspend_count ?? 0) + 1,
                    'late_count'          => 0,
                ]);
                $stat->refresh();
            }

            $rows[] = [
                $designer->name,
                $stat->late_count,
                $stat->total_late_count,
                $stat->daily_order_limit,
                $stat->isSuspended() ? 'SUSPENDED' : $stat->availability_status,
                $stat->suspended_until ? $stat->suspended_until->format('Y-m-d H:i') : '-',
            ];
        }

        $this->table(
            ['Designer', 'Late (Siklus)', 'Total Late', 'Daily Limit', 'Status', 'Suspended Until'],
            $rows
        );

        return self::SUCCESS;
    }
}
