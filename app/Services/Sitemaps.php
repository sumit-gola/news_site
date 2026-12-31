<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use XMLWriter;

final class Sitemaps
{
    private const TYPES = ['articles', 'pages', 'categories', 'authors', 'tags', 'news'];

    private const ROOTS = ['/', '/news', '/about-us', '/contact-us', '/privacy-policy', '/terms-and-conditions'];

    private const NS = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    // Apply eligibility before counting or paginating, including on imported archives.
    private function canonical(Builder $query, string $path, string $slug): void
    {
        $prefix = url($path).'/';
        $target = $query->getConnection()->getDriverName() === 'sqlite'
            ? "? || $slug" : "concat(?, $slug)";
        $query->where(function ($q) use ($target, $prefix) {
            $q->whereNull('canonical_url')->orWhere('canonical_url', '')
                ->orWhereRaw("rtrim(canonical_url) = $target", [$prefix]);
        });
    }

    private function query(string $kind): Builder
    {
        $visible = fn ($q) => $q->where('articles.status', 'published')->where('articles.published_at', '<=', now());

        return match ($kind) {
            'news','articles' => Article::published()->reorder()
                ->select(['id', 'slug', 'title', 'published_at', 'updated_at'])
                ->where(function ($q) {
                    $controls = Schema::hasColumn('article_meta', 'noindex');
                    $q->doesntHave('meta')->orWhereHas('meta', function ($meta) use ($controls) {
                        $meta->when($controls, fn ($m) => $m->where('noindex', false));
                        $this->canonical($meta, 'news', 'articles.slug');
                    });
                })
                ->when($kind === 'news', fn ($q) => $q->with('meta'))
                ->when($kind === 'news', fn ($q) => $q->where('published_at', '>=', now()->subHours(48))),
            'pages' => Page::published()->where('noindex', false)->tap(fn ($q) => $this->canonical($q, 'page', 'pages.slug'))->select('id', 'slug', 'updated_at', 'canonical_url'),
            'categories' => Category::active()->whereHas('articles', $visible)->select('id', 'slug'),
            'tags' => Tag::whereHas('articles', $visible)->select('id', 'slug'),
            'authors' => User::whereHas('articles', $visible)->select('id', 'name'),
        };
    }

    private function path(string $kind, int $part): string
    {
        $path = $kind === 'news' ? 'news-sitemap' : "sitemap-$kind";

        return url($path.($part > 1 ? "-$part" : '').'.xml');
    }

    private function pages(string $kind): int
    {
        return max($kind === 'pages' ? 1 : 0, (int) ceil($this->query($kind)->count() / 1000));
    }

    public function xml(string $kind = 'index', int $part = 1): string
    {
        abort_unless($kind === 'index' || in_array($kind, self::TYPES, true), 404);
        abort_unless($part >= 1 && $part <= 50000, 404);

        // The news eligibility window slides even without editorial writes.
        if ($kind === 'news') {
            return $this->build($kind, $part);
        }

        return PublicCache::remember("xml:v2:$kind:$part", 60, fn () => $this->build($kind, $part));
    }

    private function build(string $kind, int $part): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement($kind === 'index' ? 'sitemapindex' : 'urlset');
        $xml->writeAttribute('xmlns', self::NS);
        if ($kind === 'index') {
            foreach (self::TYPES as $type) {
                $count = $this->pages($type);
                for ($page = 1; $page <= $count; $page++) {
                    $xml->startElement('sitemap');
                    $xml->writeElement('loc', $this->path($type, $page));
                    $xml->endElement();
                }
            }
        } else {
            if ($kind === 'news') {
                $xml->writeAttribute('xmlns:news', 'http://www.google.com/schemas/sitemap-news/0.9');
            }
            if ($kind === 'pages' && $part === 1) {
                foreach (self::ROOTS as $root) {
                    $xml->startElement('url');
                    $xml->writeElement('loc', url($root));
                    $xml->endElement();
                }
            }
            $records = $this->query($kind)->orderBy('id')->forPage($part, 1000)->get();
            abort_if($part > 1 && $records->isEmpty(), 404);
            foreach ($records as $record) {
                $loc = match ($kind) {
                    'authors' => url('author/'.Str::slug($record->name).'-'.$record->id),
                    'categories' => url('category/'.$record->slug),
                    'tags' => url('tag/'.$record->slug),
                    'pages' => url('page/'.$record->slug),
                    default => url('news/'.$record->slug),
                };
                $xml->startElement('url');
                $xml->writeElement('loc', $loc);
                if ($kind === 'news') {
                    $xml->startElement('news:news');
                    $xml->startElement('news:publication');
                    $xml->writeElement('news:name', 'Tejyug News');
                    $xml->writeElement('news:language', $record->meta?->language ?? PublicSeo::language($record->title));
                    $xml->endElement();
                    $xml->writeElement('news:publication_date', $record->published_at->toAtomString());
                    $xml->writeElement('news:title', $record->title);
                    $xml->endElement();
                } elseif ($record->updated_at ?? null) {
                    $xml->writeElement('lastmod', $record->updated_at->toAtomString());
                }
                $xml->endElement();
            }
        }
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }
}
