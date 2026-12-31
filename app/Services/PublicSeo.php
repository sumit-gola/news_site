<?php

namespace App\Services;

use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class PublicSeo
{
    public static function language(string $text): string
    {
        return preg_match_all('/\p{Devanagari}/u', $text) > preg_match_all('/[a-z]/i', $text) ? 'hi' : 'en';
    }

    public static function render(string $component, array $props): Response
    {
        $props['policies'] = PublicCache::remember('policies', 300, fn () => \App\Models\Page::published()
            ->whereIn('slug', ['editorial-policy', 'corrections-policy'])->get(['title', 'slug'])->map->only(['title', 'slug'])->all());
        $props['seo'] = self::metadata($component, $props);

        return Inertia::render($component, $props);
    }

    private static function metadata(string $component, array $props): array
    {
        $site = 'Tejyug News';
        $article = $props['article'] ?? null;
        $page = $props['page'] ?? [];
        $preview = $props['preview'] ?? [];
        $author = $props['author'] ?? null;
        $name = $props['category']['name'] ?? $props['tag']['name'] ?? $author['name'] ?? '';
        $title = match ($component) {
            'public/Home' => 'Latest Hindi News, Breaking News & Business Updates',
            'public/NewsIndex' => 'Latest News',
            'public/Category' => $name.' News',
            'public/Tag' => $name.' News and Updates',
            'public/Author' => $name.' – Articles and Latest News',
            'public/Search' => 'Search News',
            'public/ArticleShow' => $preview['title'],
            default => ($page['meta_title'] ?? null) ?: $page['title'],
        };
        $listing = isset($props['articles']);
        $number = $listing ? $props['articles']->currentPage() : 1;
        $title .= $number > 1 ? ' – Page '.$number : '';
        $base = $author ? url('author/'.$author['slug']) : request()->url();
        $url = $preview['url'] ?? url(($page['canonical_url'] ?? null) ?: $base);
        if ($number > 1) {
            $url .= '?page='.$number;
        }
        $noindex = ($article['meta']['noindex'] ?? false) || $component === 'public/Search' || ($page['noindex'] ?? false)
            || ($listing && ($props['articles']->isEmpty() || request()->hasAny(['sort', 'q', 'tag', 'category', 'author', 'from_date', 'to_date', 'per_page'])));
        $summary = $preview['description'] ?? (($page['meta_description'] ?? '') ?: ($page['description'] ?? $page['excerpt'] ?? ''));
        if (! $summary && is_string($page['content'] ?? null)) {
            $summary = Str::limit(Str::squish(html_entity_decode(strip_tags($page['content']))), 180);
        }
        $description = $summary ?: match ($component) {
            'public/Home' => 'Read breaking news in Hindi and English, market updates, technology, sports and national headlines from Tejyug News.',
            'public/Author' => "Read articles and reports by $name on Tejyug News.",
            default => "Explore $title on Tejyug News. Read recent stories and follow the latest developments.",
        };
        $lang = $article['meta']['language'] ?? self::language(($article['title'] ?? $title).' '.Str::limit(strip_tags($article['content'] ?? $description), 500));
        $image = $preview['image'] ?? url(($page['og_image'] ?? null) ?: ($page['featured_image_url'] ?? '/logo5.png'));
        $meta = [
            'description' => $description,
            'robots' => $noindex ? 'noindex,follow' : 'index,follow,max-image-preview:large',
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $title, 'twitter:description' => $description, 'twitter:image' => $image,
        ];
        $og = [
            'og:type' => $article ? 'article' : 'website', 'og:site_name' => $site,
            'og:title' => $title, 'og:description' => $description, 'og:url' => $url,
            'og:image' => $image, 'og:image:alt' => ($article['meta']['image_alt'] ?? null) ?: ($article['title'] ?? $title),
        ];
        if ($article && $image === $article['featured_image_url'] && ! empty($article['variants'])) {
            $og['og:image:width'] = (string) $article['variants']['width'];
            $og['og:image:height'] = (string) $article['variants']['height'];
        }
        $publisher = ['@type' => 'NewsMediaOrganization', '@id' => url('/').'#publisher',
            'name' => $site, 'url' => url('/'), 'logo' => ['@type' => 'ImageObject', 'url' => asset('logo5.png')]];
        if (config('publication.profiles')) {
            $publisher['sameAs'] = config('publication.profiles');
        }
        if (filter_var(config('publication.email'), FILTER_VALIDATE_EMAIL)) {
            $publisher['email'] = config('publication.email');
        }
        $website = ['@type' => 'WebSite', '@id' => url('/').'#website', 'name' => $site, 'url' => url('/'), 'publisher' => ['@id' => $publisher['@id']]];
        $entity = ['@type' => $listing ? 'CollectionPage' : 'WebPage', '@id' => $url.'#page',
            'url' => $url, 'name' => $title, 'description' => $description, 'inLanguage' => $lang, 'isPartOf' => ['@id' => $website['@id']]];
        $crumbs = [['name' => 'Home', 'item' => url('/')]];
        if ($author) {
            $entity['@type'] = 'ProfilePage';
            $entity['mainEntity'] = ['@type' => 'Person', 'name' => $name, 'url' => $base];
        }
        if ($article) {
            $category = $article['categories'][0] ?? null;
            $tags = array_column($article['tags'], 'name');
            $entity['@type'] = 'NewsArticle';
            $entity += [
                'headline' => $article['title'], 'mainEntityOfPage' => $url, 'image' => [$article['featured_image_url'] ?: $image],
                'publisher' => ['@id' => $publisher['@id']], 'isAccessibleForFree' => true,
                'wordCount' => $article['word_count'],
                'datePublished' => $article['published_at'], 'dateModified' => max($article['updated_at'], $article['published_at']),
            ];
            $og['article:published_time'] = $entity['datePublished'];
            $og['article:modified_time'] = $entity['dateModified'];
            if ($article['author_slug']) {
                $meta['author'] = $article['author']['name'];
                $og['article:author'] = url('author/'.$article['author_slug']);
                $entity['author'] = ['@type' => 'Person', 'name' => $meta['author'], 'url' => $og['article:author']];
            }
            if ($category) {
                $og['article:section'] = $entity['articleSection'] = $category['name'];
                $crumbs[] = ['name' => $category['name'], 'item' => url('category/'.$category['slug'])];
            }
            if ($tags) {
                $entity['keywords'] = $tags;
                $og['article:tag'] = $tags[0];
            }
        }
        $graph = [$publisher, $website, $entity];
        if ($component !== 'public/Home') {
            $crumbs[] = ['name' => $title, 'item' => $url];
            $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(
                fn ($item, $i) => ['@type' => 'ListItem', 'position' => $i + 1] + $item, $crumbs, array_keys($crumbs))];
        }
        $schema = ['@context' => 'https://schema.org', '@graph' => $graph];
        $title = $component === 'public/Home' ? "$site | $title" : (Str::endsWith($title, $site) ? $title : "$title | $site");

        return compact('title', 'meta', 'og', 'url', 'lang', 'schema');
    }
}
