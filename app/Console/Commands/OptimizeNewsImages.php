<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Services\NewsImages;
use App\Services\PublicCache;
use Illuminate\Console\Command;
use Throwable;

class OptimizeNewsImages extends Command
{
    protected $signature = 'news:images {--after=0} {--limit=100}';

    protected $description = 'Generate responsive variants of published local news images without overwriting uploads';

    public function handle(NewsImages $images): int
    {
        if (! extension_loaded('gd')) {
            $this->error('Enable the GD extension.');

            return self::FAILURE;
        }
        $failures = $generated = $visited = 0;
        $last = max(0, (int) $this->option('after'));
        $articles = Article::published()->reorder()->where('id', '>', $last)
            ->select('id', 'featured_image', 'thumbnail')->lazyById(100);
        foreach ($articles as $article) {
            foreach (array_unique([$article->featured_image, $article->thumbnail]) as $path) {
                try {
                    $generated += (int) $images->generate($path);
                } catch (Throwable $error) {
                    $this->warn("Article {$article->id}: ".$error->getMessage());
                    $failures++;
                }
            }
            $last = $article->id;
            if (++$visited >= max(1, (int) $this->option('limit'))) {
                break;
            }
        }
        if ($generated) {
            PublicCache::invalidate();
        }
        $this->info("Processed $visited articles, generated $generated image sets. Resume with --after=$last");

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
