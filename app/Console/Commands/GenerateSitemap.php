<?php

namespace App\Console\Commands;

use App\Services\SitemapService;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate {--if-needed : Only warm stale or missing manifests}';

    protected $description = 'Refresh the article and Google News sitemap caches';

    public function handle(SitemapService $service): int
    {
        if (! $this->option('if-needed')) {
            SitemapService::invalidate();
        }
        $service->index();
        $this->info('Sitemap caches refreshed.');

        return self::SUCCESS;
    }
}
