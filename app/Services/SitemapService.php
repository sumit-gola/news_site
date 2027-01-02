<?php

namespace App\Services;

use App\Models\Article;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SitemapService
{
    private const HEADER = '<?xml version="1.0" encoding="UTF-8"?>';
    private const XMLNS = 'xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"';
    private const NEWS = ' xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"';

    public static function invalidate(): void
    {
        Cache::forever('sitemap:version', (string) Str::uuid());
    }

    public function url(string $route, string $parameter = ''): string
    {
        return rtrim(config('app.url'), '/').route($route, $parameter === '' ? [] : [$parameter], false);
    }

    public function index(): string
    {
        $xml = self::HEADER.'<sitemapindex '.self::XMLNS.'>';
        foreach ([false, true] as $news) {
            foreach ($this->manifest($news) as $feed => $key) {
                $xml .= '<sitemap><loc>'.$this->escape($this->url('sitemap.show', $feed)).'</loc></sitemap>';
            }
        }

        return $xml.'</sitemapindex>';
    }

    public function page(string $feed): ?array
    {
        $news = str_starts_with($feed, 'news-sitemap');
        $key = $this->manifest($news)[$feed] ?? null;
        if ($key === null) {
            return null;
        }

        // Recover if the cache evicted a page before its manifest.
        if ($blocks = Cache::get($key)) {
            return $blocks;
        }

        $key = $this->manifest($news, true)[$feed] ?? null;

        return $key ? Cache::get($key) : null;
    }

    private function manifest(bool $news, bool $refresh = false): array
    {
        $prefix = $news ? 'news-sitemap' : 'sitemap-articles';
        $key = 'sitemap:manifest:'.$prefix;

        if (! $refresh && ($pages = $this->currentPages($key))) {
            return $pages;
        }

        return Cache::lock($key.':lock', 300)->block(30, function () use ($key, $prefix, $news, $refresh) {
            if (! $refresh && ($pages = $this->currentPages($key))) {
                return $pages;
            }

            $version = $this->version();
            $previous = Cache::get($key)['pages'] ?? [];
            $now = now()->toImmutable()->startOfSecond();
            $expires = $now->addHour()->timestamp;
            $future = Article::where('status', 'published')->where('published_at', '>', $now)->min('published_at');
            if ($future) {
                $expires = min($expires, CarbonImmutable::parse($future)->timestamp);
            }

            $query = Article::published()->reorder()->where('published_at', '<=', $now)
                ->select(['id', 'slug', 'title', 'published_at', 'updated_at'])
                ->when($news, fn ($builder) => $builder->with('meta:article_id,canonical_url'));

            if ($news) {
                $query->where('published_at', '>', $now->subHours(48));
                $oldest = (clone $query)->toBase()->min('published_at');
                if ($oldest) {
                    $expires = min($expires, CarbonImmutable::parse($oldest)->timestamp + 172800);
                }
            }

            $pages = [];
            $generation = (string) Str::uuid();
            foreach ($this->split($this->newestFirst($query), $news) as $i => $blocks) {
                $feed = $prefix.($i ? '-'.($i + 1) : '');
                $pages[$feed] = $generation.':'.$feed;
                Cache::put($pages[$feed], $blocks, 3700);
            }

            // Publish only complete sets. Keep the manifest until replaced so
            // database caches can explicitly reclaim superseded pages.
            Cache::forever($key, compact('version', 'expires', 'pages'));
            foreach ($previous as $oldKey) {
                Cache::forget($oldKey);
            }

            return $pages;
        });
    }

    private function version(): string
    {
        $revision = Cache::rememberForever('sitemap:version', fn () => (string) Str::uuid());

        return $revision.serialize([config('app.url'), config('sitemap')]);
    }

    private function currentPages(string $key): ?array
    {
        $manifest = Cache::get($key);
        if ($manifest && $manifest['expires'] > now()->timestamp && $manifest['version'] === $this->version()) {
            return $manifest['pages'];
        }

        return null;
    }

    private function newestFirst(Builder $query): \Generator
    {
        $query->orderByDesc('published_at')->orderByDesc('id');
        $last = null;
        do {
            $page = clone $query;
            if ($last) {
                // Continue past the last row even when many articles share a publication time.
                $page->where(fn ($q) => $q->where('published_at', '<', $last->published_at)
                    ->orWhere(fn ($tie) => $tie->where('published_at', $last->published_at)->where('id', '<', $last->id)));
            }
            $batch = $page->limit(500)->get();
            yield from $batch;
            $last = $batch->last();
        } while ($batch->count() === 500);
    }

    private function split(iterable $articles, bool $news): \Generator
    {
        $limit = $news ? min(1000, config('sitemap.news_limit')) : min(50000, config('sitemap.article_limit'));
        $maxBytes = min(52428800, config('sitemap.byte_limit'));
        $header = self::HEADER.'<urlset '.self::XMLNS.($news ? self::NEWS : '').'>';
        $footer = '</urlset>';
        $buffer = $header;
        $size = strlen($header.$footer);
        $count = 0;
        $blocks = [];

        foreach ($articles as $article) {
            $url = $this->url('news.show', $article->slug);
            // The archive lists every public route, including imported articles.
            $canonical = $news ? trim((string) $article->meta?->canonical_url) : '';
            if ($canonical !== '' && $canonical !== $url) {
                continue;
            }

            $entry = '<url><loc>'.$this->escape($url).'</loc>';
            if ($news) {
                $entry .= '<news:news><news:publication><news:name>'.$this->escape(config('sitemap.publication'))
                    .'</news:name><news:language>'.$this->escape(config('sitemap.language'))
                    .'</news:language></news:publication><news:publication_date>'.$article->published_at->toAtomString()
                    .'</news:publication_date><news:title>'.$this->escape($article->title).'</news:title></news:news>';
            } else {
                $entry .= '<lastmod>'.($article->updated_at ?? $article->published_at)->toAtomString().'</lastmod>';
            }
            $entry .= '</url>';

            if ($count && ($count >= $limit || $size + strlen($entry) > $maxBytes)) {
                $blocks[] = $this->compress($buffer.$footer);
                yield $blocks;
                $blocks = [];
                $buffer = $header;
                $size = strlen($header.$footer);
                $count = 0;
            }

            $buffer .= $entry;
            $size += strlen($entry);
            $count++;
            if (strlen($buffer) >= 262144) {
                $blocks[] = $this->compress($buffer);
                $buffer = '';
            }
        }

        $blocks[] = $this->compress($buffer.$footer);
        yield $blocks;
    }

    private function compress(string $xml): string
    {
        // Keep binary data safe in Laravel's text-backed database cache.
        return base64_encode(gzencode($xml, 1));
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
    }
}
