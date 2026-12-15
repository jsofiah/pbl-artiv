<?php

namespace App\Observers;

use App\Models\ProductTier;
use App\Services\R2StorageService;
use Illuminate\Support\Facades\Log;

class ProductTierObserver
{
    public function forceDeleted(ProductTier $tier): void
    {
        if (! $tier->thumbnail_url) {
            return;
        }

        try {
            app(R2StorageService::class)->delete($tier->thumbnail_url, R2StorageService::DISK_PUBLIC);
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus thumbnail tier di R2 saat forceDelete: ' . $e->getMessage());
        }
    }
}
