<?php

namespace App\Observers;

use App\Http\Controllers\Customer\BerandaController;
use App\Models\Product;
use App\Services\R2StorageService;
use Illuminate\Support\Facades\Log;

class ProductObserver
{
    /** @var array<string, list<string>> */
    private static array $pendingTierThumbnails = [];

    public function saved(Product $product): void
    {
        if ($product->wasRecentlyCreated || $product->isDirty(['is_active', 'thumbnail_url', 'name'])) {
            BerandaController::forgetHomeCache();
        }
    }

    public function deleted(Product $product): void
    {
        BerandaController::forgetHomeCache();
    }

    public function restored(Product $product): void
    {
        BerandaController::forgetHomeCache();
    }

    public function forceDeleting(Product $product): void
    {
        self::$pendingTierThumbnails[$product->id] = $product->tiers()
            ->withTrashed()
            ->whereNotNull('thumbnail_url')
            ->pluck('thumbnail_url')
            ->all();
    }

    public function forceDeleted(Product $product): void
    {
        BerandaController::forgetHomeCache();

        $urls = array_filter(array_merge(
            [$product->thumbnail_url],
            self::$pendingTierThumbnails[$product->id] ?? []
        ));
        unset(self::$pendingTierThumbnails[$product->id]);

        /** @var R2StorageService $storage */
        $storage = app(R2StorageService::class);

        foreach ($urls as $url) {
            try {
                $storage->delete($url, R2StorageService::DISK_PUBLIC);
            } catch (\Throwable $e) {
                Log::error('Gagal menghapus thumbnail katalog/tier di R2 saat forceDelete: ' . $e->getMessage());
            }
        }
    }
}