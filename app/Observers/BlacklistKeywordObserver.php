<?php

namespace App\Observers;

use App\Models\BlacklistKeyword;

class BlacklistKeywordObserver
{
    public function deleted(BlacklistKeyword $keyword): void
    {
        cache()->forget('blacklist_keywords_v2');
    }

    public function restored(BlacklistKeyword $keyword): void
    {
        cache()->forget('blacklist_keywords_v2');
    }

    public function forceDeleted(BlacklistKeyword $keyword): void
    {
        cache()->forget('blacklist_keywords_v2');
    }
}
