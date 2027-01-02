<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PublicController extends Controller
{
    private const CARD_COLUMNS = [
        'articles.id', 'articles.user_id', 'articles.title', 'articles.slug', 'articles.excerpt',
        'articles.featured_image', 'articles.thumbnail', 'articles.views', 'articles.published_at', 'articles.updated_at',
    ];

    // ─── News Listing ────────────────────────────────────────────────────────

    public function news(Request $request): Response
    {
        $query = $this->articleCards()
            ->with(['author:id,name', 'categories:id,name,color,slug']);

        $articles = $query
            ->when($request->get('q'), function ($q, $search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%")
                        ->orWhereHas('tags', fn ($tagQuery) => $tagQuery->where('tags.name', 'like', "%{$search}%"));
                });
            })
            ->when($request->get('category'), fn ($q, $slug) => $q->whereHas('categories', fn ($catQuery) => $catQuery->where('slug', $slug)))
            ->when($request->get('tag'), fn ($q, $slug) => $q->whereHas('tags', fn ($tagQuery) => $tagQuery->where('slug', $slug)))
            ->when($request->get('author'), fn ($q, $authorId) => $q->where('user_id', (int) $authorId))
            ->when($request->get('from_date'), fn ($q, $fromDate) => $q->whereDate('published_at', '>=', $fromDate))
            ->when($request->get('to_date'), fn ($q, $toDate) => $q->whereDate('published_at', '<=', $toDate))
            ->when($request->get('sort') === 'popular', fn ($q) => $q->reorder('views', 'desc'))
            ->when($request->get('sort') === 'oldest',  fn ($q) => $q->reorder('published_at', 'asc'))
            ->when($request->get('sort') === 'title',   fn ($q) => $q->reorder('title', 'asc'))
            ->paginate((int) $request->integer('per_page', 12))
            ->withQueryString()
            ->through(fn (Article $a) => $this->articleCardData($a));

        return Inertia::render('public/NewsIndex', [
            'articles'      => $articles,
            'filters'       => $request->only(['q', 'category', 'tag', 'author', 'from_date', 'to_date', 'sort', 'per_page']),
            'categories'    => Category::active()->whereNull('parent_id')->orderBy('order')->get(['id', 'name', 'slug', 'color']),
            'tags'          => Tag::orderBy('name')->limit(30)->get(['id', 'name', 'slug']),
            'authors'       => User::query()
                ->whereHas('articles', fn ($q) => $q->where('status', 'published'))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'slug' => $this->authorSlug($user),
                ]),
            'navCategories' => fn () => $this->navCategories(),
        ]);
    }

    // ─── Home Page ───────────────────────────────────────────────────────────

    public function home(): Response
    {
        $columns = [
            'articles.id', 'articles.title', 'articles.slug', 'articles.excerpt',
            'articles.featured_image', 'articles.views', 'articles.published_at',
        ];
        $cardData = static fn (Article $article) => $article->setAppends(['featured_image_url'])
            ->makeHidden(['featured_image', 'pivot'])
            ->toArray();

        $latest = fn () => $this->articleCards()->select($columns)
            ->with('categories:id,name,color,slug')
            ->limit(6)
            ->get()
            ->map($cardData);

        // The ticker and Most Read list only need headlines and view counts.
        $trending = fn () => Article::published()
            ->reorder('views', 'desc')
            ->orderByDesc('published_at')
            ->limit(10)
            ->get(['id', 'title', 'slug', 'views'])
            ->map(fn (Article $article) => $article->only(['id', 'title', 'slug', 'views']));

        $editorPicks = fn () => $this->articleCards()->select($columns)
            ->with('categories:id,name,color,slug')
            ->limit(4)
            ->get()
            ->map($cardData);

        // Load the top four articles per category in one eager-load query.
        $categoryGroups = fn () => Category::active()
            ->whereNull('parent_id')
            ->orderBy('order')
            ->limit(6)
            ->with(['articles' => fn ($articles) => $articles
                ->select($columns)
                ->published()
                ->with('categories:id,name,color,slug')
                ->limit(4)])
            ->get(['id', 'name', 'slug', 'color', 'icon', 'description'])
            ->map(fn (Category $category) => [
                ...$category->attributesToArray(),
                'articles' => $category->articles->map($cardData),
            ])
            ->filter(fn ($group) => count($group['articles']) > 0)
            ->values();

        return Inertia::render('public/Home', [
            'latest'         => $latest,
            'trending'       => $trending,
            'editorPicks'    => Inertia::optional($editorPicks),
            'categoryGroups' => Inertia::optional($categoryGroups),
            'navCategories'  => fn () => $this->navCategories(),
        ]);
    }

    // ─── Article Detail ───────────────────────────────────────────────────────

    public function show(Article $article): Response|RedirectResponse
    {
        if (! $article->isPublished() || $article->published_at->isFuture()) {
            return redirect()->route('home');
        }

        Article::withoutTimestamps(fn () => $article->increment('views'));
        $article->load(['author:id,name', 'categories:id,name,color,slug', 'tags:id,name,slug', 'meta']);

        $sidebar = $this->articleSidebar($article);

        $comments = Comment::approved()
            ->topLevel()
            ->where('article_id', $article->id)
            ->with([
                'user:id,name',
                'approvedReplies:id,parent_id,user_id,body,guest_name,created_at',
                'approvedReplies.user:id,name',
            ])
            ->orderBy('created_at')
            ->get(['id', 'parent_id', 'user_id', 'body', 'guest_name', 'created_at'])
            ->map(fn (Comment $c) => $this->serializeComment($c, true));

        $custom = $this->shareImageUrl($article->meta?->og_image);
        $featured = $this->shareImageUrl($article->featured_image);
        // The editor also saves the featured image as the default OG image.
        $image = ($custom !== $featured ? $custom : null)
            ?? $this->shareImageUrl($article->thumbnail)
            ?? $featured
            ?? url('/logo5.png');
        $summary = trim((string) $article->meta?->meta_description) ?: (trim((string) $article->excerpt) ?: $article->content);

        $preview = [
            'title' => trim((string) $article->meta?->meta_title) ?: $article->title,
            'description' => Str::of(html_entity_decode(strip_tags($summary), ENT_QUOTES | ENT_HTML5, 'UTF-8'))->squish()->limit(200)->toString(),
            'image' => $image,
            'imageInfo' => $this->shareImageInfo($image),
            'url' => url(trim((string) $article->meta?->canonical_url) ?: request()->url()),
            'site' => config('app.name'),
        ];

        // Give WhatsApp a fresh link only when the preview metadata changes.
        $version = substr(hash('sha256', 'article-preview-v2:'.json_encode($preview, JSON_THROW_ON_ERROR)), 0, 12);

        return Inertia::render('public/ArticleShow', [
            'preview' => $preview,
            'whatsappUrl' => url()->query(request()->url(), ['preview' => $version]),
            'article'       => array_merge($article->toArray(), [
                'author_slug' => $article->author ? $this->authorSlug($article->author) : null,
            ]),
            'related'       => $sidebar['related'],
            'trending'      => $sidebar['trending'],
            'navCategories' => $sidebar['navigation'],
            'comments'      => $comments,
            'commentsCount' => Comment::approved()->where('article_id', $article->id)->count(),
        ]);
    }

    // ─── Category Page ────────────────────────────────────────────────────────

    public function category(Request $request, Category $category): Response
    {
        abort_unless($category->is_active, 404);

        // The route binding already resolved the category. Use the indexed pivot directly.
        $feed = fn () => Article::published()
            ->join('article_category as ac', 'ac.article_id', '=', 'articles.id')
            ->where('ac.category_id', $category->id);

        $articles = fn () => $feed()
            ->select(['articles.id', 'articles.user_id', 'articles.title', 'articles.slug',
                'articles.excerpt', 'articles.featured_image', 'articles.views', 'articles.published_at', 'articles.updated_at'])
            ->with(['author:id,name', 'categories:id,name,color,slug'])
            ->when($request->get('tag'), fn ($q, $slug) => $q->whereHas('tags', fn ($tags) => $tags->where('slug', $slug)))
            ->when($request->get('sort') === 'popular', fn ($q) => $q->reorder('views', 'desc'))
            ->when($request->get('sort') === 'oldest', fn ($q) => $q->reorder('published_at', 'asc'))
            ->orderByDesc('articles.id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Article $item) => $item->setAppends(['featured_image_url'])
                ->makeHidden(['featured_image', 'user_id'])->toArray());

        // Share one cache read across props and skip it entirely on partial visits.
        $sidebar = function () use ($category) {
            static $data;

            return $data ??= $this->categorySidebar($category);
        };

        return Inertia::render('public/Category', [
            'category' => fn () => $category->load([
                'parent:id,name,slug',
                'children' => fn ($query) => $query->where('is_active', true)
                    ->select('id', 'parent_id', 'name', 'slug', 'icon'),
            ]),
            'articles' => $articles,
            'filters' => $request->only(['sort', 'tag']),
            'tags' => fn () => $sidebar()['tags'],
            'trending' => fn () => $feed()->reorder('views', 'desc')->orderByDesc('published_at')
                ->limit(6)->get(['articles.id', 'title', 'slug', 'views', 'published_at'])
                ->map(fn (Article $item) => $item->only(['id', 'title', 'slug', 'views', 'published_at'])),
            'otherCategories' => fn () => $sidebar()['otherCategories'],
            'navCategories' => fn () => $sidebar()['navigation'],
        ]);
    }

    private function categorySidebar(Category $category): array
    {
        return Cache::remember("category-sidebar:v1:{$category->id}", 60, function () use ($category) {
            return [
                'tags' => Tag::query()
                    ->whereHas('articles', fn ($query) => $query->published()->reorder()
                        ->whereHas('categories', fn ($categories) => $categories->whereKey($category->id)))
                    ->orderBy('name')->limit(30)->get(['id', 'name', 'slug'])->toArray(),
                'otherCategories' => Category::active()->whereNull('parent_id')->whereKeyNot($category->id)
                    ->select(['id', 'name', 'slug', 'color', 'icon'])
                    ->withCount(['articles' => fn ($query) => $query->published()->reorder()])
                    ->orderByDesc('articles_count')->limit(10)->get()->toArray(),
                'navigation' => $this->navCategories(),
            ];
        });
    }

    // ─── Tag Page ──────────────────────────────────────────────────────────────

    public function tag(Request $request, Tag $tag): Response
    {
        $articles = $this->articleCards()
            ->with('author:id,name')
            ->whereHas('tags', fn ($q) => $q->where('tags.id', $tag->id))
            ->when($request->get('sort') === 'popular', fn ($q) => $q->reorder('views', 'desc'))
            ->when($request->get('sort') === 'oldest',  fn ($q) => $q->reorder('published_at', 'asc'))
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Article $a) => $this->articleCardData($a));

        return Inertia::render('public/Tag', [
            'tag'           => $tag,
            'articles'      => $articles,
            'filters'       => $request->only(['sort']),
            'navCategories' => fn () => $this->navCategories(),
        ]);
    }

    // ─── Author Page ───────────────────────────────────────────────────────────

    public function author(Request $request, string $authorSlug): Response
    {
        $author = $this->resolveAuthorBySlug($authorSlug);

        abort_unless($author !== null, 404);

        $articles = $this->articleCards()
            ->with('categories:id,name,color,slug')
            ->where('user_id', $author->id)
            ->when($request->get('sort') === 'popular', fn ($q) => $q->reorder('views', 'desc'))
            ->when($request->get('sort') === 'oldest',  fn ($q) => $q->reorder('published_at', 'asc'))
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Article $a) => $this->articleCardData($a));

        // Author stats
        $totalArticles = $articles->total();
        $totalViews    = Article::published()->where('user_id', $author->id)->sum('views');

        // Top 5 most-read articles (sidebar)
        $mostRead = $this->articleCards()
            ->with(['categories:id,name,color,slug'])
            ->where('user_id', $author->id)
            ->orderByDesc('views')
            ->limit(5)
            ->get()
            ->map(fn (Article $a) => $this->articleCardData($a));

        // Categories the author writes in most
        $authorCategories = \App\Models\Category::whereHas('articles', fn ($q) => $q->where('status', 'published')->where('user_id', $author->id))
            ->withCount(['articles' => fn ($q) => $q->where('status', 'published')->where('user_id', $author->id)])
            ->orderByDesc('articles_count')
            ->limit(8)
            ->get(['id', 'name', 'slug', 'color', 'icon']);

        return Inertia::render('public/Author', [
            'author' => [
                'id'      => $author->id,
                'name'    => $author->name,
                'slug'    => $this->authorSlug($author),
                'bio'     => 'Staff journalist covering breaking stories and in-depth reporting.',
                'joined'  => $author->created_at?->format('M Y'),
            ],
            'stats' => [
                'total_articles' => $totalArticles,
                'total_views'    => (int) $totalViews,
            ],
            'mostRead'         => $mostRead,
            'authorCategories' => $authorCategories,
            'articles'         => $articles,
            'filters'          => $request->only(['sort']),
            'navCategories'    => fn () => $this->navCategories(),
        ]);
    }

    // ─── Search ───────────────────────────────────────────────────────────────

    public function search(Request $request): Response
    {
        $q       = trim($request->get('q', ''));
        $results = null;

        if ($q !== '') {
            $results = $this->articleCards()
                ->with(['author:id,name', 'categories:id,name,color,slug'])
                ->where(function ($query) use ($q) {
                    $query->where('title',   'like', "%{$q}%")
                        ->orWhere('excerpt', 'like', "%{$q}%")
                        ->orWhereHas('tags', fn ($tq) => $tq->where('tags.name', 'like', "%{$q}%"));
                })
                ->when($request->get('category'), fn ($query, $slug) => $query->whereHas('categories', fn ($catQuery) => $catQuery->where('slug', $slug)))
                ->when($request->get('sort') === 'popular', fn ($query) => $query->reorder('views', 'desc'))
                ->when($request->get('sort') === 'oldest',  fn ($query) => $query->reorder('published_at', 'asc'))
                ->paginate(12)
                ->withQueryString()
                ->through(fn (Article $a) => $this->articleCardData($a));
        }

        return Inertia::render('public/Search', [
            'results'       => $results,
            'query'         => $q,
            'filters'       => $request->only(['category', 'sort']),
            'categories'    => Category::active()->whereNull('parent_id')->orderBy('order')->get(['id', 'name', 'slug', 'color']),
            'navCategories' => fn () => $this->navCategories(),
        ]);
    }

    // ─── Static Pages ──────────────────────────────────────────────────────────

    public function staticPage(string $slug): Response
    {
        $pages = [
            'about-us' => [
                'title' => 'About Us',
                'description' => 'NewsPortal delivers timely, factual, and independent journalism across politics, tech, business, sports, and world affairs.',
                'content' => [
                    'We are a digital-first newsroom focused on clarity, speed, and trust.',
                    'Our editorial workflow is designed to verify sources before publishing.',
                    'We cover stories that matter with context, not just headlines.',
                ],
            ],
            'contact-us' => [
                'title' => 'Contact Us',
                'description' => 'Reach our editorial desk, advertising team, or technical support.',
                'content' => [
                    'Editorial: editor@newsportal.com',
                    'Advertising: ads@newsportal.com',
                    'General Inquiries: support@newsportal.com',
                ],
            ],
            'privacy-policy' => [
                'title' => 'Privacy Policy',
                'description' => 'How we collect, process, and protect your data while using NewsPortal.',
                'content' => [
                    'We collect minimal analytics and account data required to operate the service.',
                    'We do not sell personal data to third parties.',
                    'You can request account data export or deletion at any time.',
                ],
            ],
            'terms-and-conditions' => [
                'title' => 'Terms & Conditions',
                'description' => 'Rules for using the NewsPortal website, content, and services.',
                'content' => [
                    'Content is provided for informational purposes.',
                    'Unauthorized scraping and republication are prohibited.',
                    'Use of the platform implies acceptance of these terms.',
                ],
            ],
        ];

        abort_unless(isset($pages[$slug]), 404);

        return Inertia::render('public/StaticPage', [
            'page' => array_merge(['slug' => $slug], $pages[$slug]),
            'navCategories' => fn () => $this->navCategories(),
        ]);
    }

    // ─── Helper ───────────────────────────────────────────────────────────────

    private function shareImageUrl(?string $value): ?string
    {
        $path = trim((string) $value);
        if ($path === '') {
            return null;
        }
        if (str_starts_with($path, '//')) {
            return request()->getScheme().':'.$path;
        }
        if (Str::startsWith($path, ['https://', 'http://', '/', 'storage/'])) {
            return url($path);
        }

        return asset('storage/'.$path);
    }

    private function shareImageInfo(string $url): ?array
    {
        // Only inspect local public uploads. Never fetch a remote URL during page rendering.
        $prefix = asset('storage').'/';
        if (! str_starts_with($url, $prefix)) {
            return null;
        }

        $relative = rawurldecode(Str::before(Str::after($url, $prefix), '?'));
        if (str_contains($relative, "\0")) {
            return null;
        }
        $root = realpath(Storage::disk('public')->path(''));
        $file = $root ? realpath($root.DIRECTORY_SEPARATOR.$relative) : false;
        if (! $file || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }

        $size = @getimagesize($file);

        return $size ? ['width' => $size[0], 'height' => $size[1], 'type' => $size['mime']] : null;
    }

    private function articleSidebar(Article $article): array
    {
        $categoryIds = $article->categories->pluck('id')->sort()->values();
        $key = 'article-sidebar:v1:'.sha1($categoryIds->implode(','));

        // Cache one extra candidate so articles sharing a sidebar can exclude themselves.
        $sidebar = Cache::remember($key, 60, function () use ($categoryIds) {
            $related = $categoryIds->isEmpty() ? [] : Article::published()
                ->whereHas('categories', fn ($query) => $query->whereIn('categories.id', $categoryIds))
                ->with('categories:id,name,color,slug')
                ->limit(5)
                ->get(['id'])
                ->mapWithKeys(fn (Article $item) => [
                    $item->id => $item->categories->map->only(['id', 'name', 'color', 'slug'])->all(),
                ])->all();

            return [
                'related' => $related,
                'trending' => Article::published()->reorder('views', 'desc')->orderByDesc('published_at')
                    ->limit(7)->pluck('id')->all(),
                'navigation' => $this->navCategories(),
            ];
        });

        // Recheck publication and fetch current headlines in one query, even on cache hits.
        $relatedIds = array_keys($sidebar['related']);
        $ids = array_diff(array_merge($relatedIds, $sidebar['trending']), [$article->id]);
        $stories = Article::published()->reorder()->whereIn('id', $ids)
            ->get(['id', 'title', 'slug', 'featured_image', 'published_at'])->keyBy('id');

        return [
            'related' => collect($relatedIds)->map(fn ($id) => $stories->get($id))->filter()->take(4)
                ->map(fn (Article $item) => [
                    ...$item->only(['id', 'title', 'slug', 'featured_image_url', 'published_at']),
                    'categories' => $sidebar['related'][$item->id],
                ])->values(),
            'trending' => collect($sidebar['trending'])->map(fn ($id) => $stories->get($id))->filter()->take(6)
                ->map(fn (Article $item) => $item->only(['id', 'title', 'slug']))->values(),
            'navigation' => $sidebar['navigation'],
        ];
    }

    private function navCategories(): array
    {
        $byParent = Category::active()
            ->orderBy('order')
            ->get(['id', 'parent_id', 'name', 'slug', 'color', 'icon'])
            ->groupBy('parent_id');

        return $this->mapCategoryChildren($byParent, null);
    }

    private function mapCategoryChildren(Collection $byParent, ?int $parentId): array
    {
        return $byParent->get($parentId, collect())->map(fn (Category $category) => [
            ...$category->only(['id', 'name', 'slug', 'color', 'icon']),
            'children' => $this->mapCategoryChildren($byParent, $category->id),
        ])->all();
    }

    private function articleCards(): Builder
    {
        return Article::published()->select(self::CARD_COLUMNS);
    }

    private function articleCardData(Article $article): array
    {
        // Eager loading the homepage category groups adds a pivot to each article.
        return $article->makeHidden('pivot')->toArray();
    }

    private function authorSlug(User $user): string
    {
        return Str::slug($user->name) . '-' . $user->id;
    }

    private function serializeComment(Comment $comment, bool $withReplies = false): array
    {
        $data = [
            'id'             => $comment->id,
            'body'           => $comment->body,
            'author_name'    => $comment->author_name,
            'author_initials'=> $comment->author_initials,
            'user_id'        => $comment->user_id,
            'parent_id'      => $comment->parent_id,
            'created_at'     => $comment->created_at?->toISOString(),
        ];

        if ($withReplies) {
            $data['replies'] = $comment->approvedReplies
                ->map(fn (Comment $r) => $this->serializeComment($r, false))
                ->values()
                ->toArray();
        }

        return $data;
    }

    private function resolveAuthorBySlug(string $slug): ?User
    {
        $id = null;

        if (preg_match('/-(\d+)$/', $slug, $matches) === 1) {
            $id = (int) $matches[1];
        }

        if ($id !== null) {
            return User::find($id);
        }

        return User::query()
            ->whereRaw('LOWER(name) LIKE ?', [str_replace('-', ' ', Str::lower($slug))])
            ->first();
    }
}
