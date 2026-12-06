<?php

namespace App\Observers;

use App\Http\Controllers\Customer\BerandaController;
use App\Models\Product;

class ProductObserver
{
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
}