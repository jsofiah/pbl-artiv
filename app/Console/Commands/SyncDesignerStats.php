<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DesignerStatService;
use Illuminate\Console\Command;

class SyncDesignerStats extends Command
{
    protected $signature = 'designer:sync-stats';

    protected $description = 'Sinkronkan ulang total_orders, completed_orders, average_rating, dan total_earning di tabel designer_stats';

    public function handle(DesignerStatService $statService): int
    {
        $designers = User::where('role', User::ROLE_DESIGNER)->pluck('id');

        foreach ($designers as $designerId) {
            $statService->syncAllForDesigner($designerId);
        }

        $this->info("Berhasil menyinkronkan statistik untuk {$designers->count()} designer.");

        return self::SUCCESS;
    }
}
