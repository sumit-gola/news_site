<?php

namespace App\Console\Commands;

use App\Services\PublicCache;
use App\Services\Sitemaps;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Refresh the dynamic sitemap index without shadowing the public routes';

    public function handle(Sitemaps $maps): int
    {
        PublicCache::invalidate();
        $maps->xml();
        $this->info(url('sitemap.xml'));

        return self::SUCCESS;
    }
}
