<?php

namespace App\Observers;

use App\Services\SitemapService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class SitemapObserver implements ShouldHandleEventsAfterCommit
{
    // Eloquent also dispatches saved when restoring a soft-deleted article.
    public function saved(): void
    {
        SitemapService::invalidate();
    }

    public function deleted(): void
    {
        SitemapService::invalidate();
    }
}
