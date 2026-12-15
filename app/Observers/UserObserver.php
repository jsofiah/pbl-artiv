<?php

namespace App\Observers;

use App\Models\User;
use App\Services\R2StorageService;
use Illuminate\Support\Facades\Log;

class UserObserver
{
    public function forceDeleted(User $user): void
    {
        if (! $user->avatar_url) {
            return;
        }

        try {
            app(R2StorageService::class)->delete($user->avatar_url, R2StorageService::DISK_PUBLIC);
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus avatar di R2 saat forceDelete user: ' . $e->getMessage());
        }
    }
}
