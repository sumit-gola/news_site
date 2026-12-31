<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Tag;
use App\Models\User;
use App\Services\PublicCache;
use App\Services\NewsImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
            ->paginate(max(1, min(48, $request->integer('per_page', 12))))
            ->withQueryString()
            ->through(fn (Article $a) => $this->articleCardData($a));

        return \App\Services\PublicSeo::render('public/NewsIndex', [
            'articles'      => $articles,
            'filters'       => $request->only(['q', 'category', 'tag', 'author', 'from_date', 'to_date', 'sort', 'per_page']),
            'categories'    => Category::active()->whereNull('parent_id')->orderBy('order')->get(['id', 'name', 'slug', 'color']),
            'tags'          => Tag::orderBy('name')->limit(30)->get(['id', 'name', 'slug']),
            'authors'       => User::query()
                ->whereHas('articles', fn ($q) => $q->where('status', 'published')->where('published_at', '<=', now()))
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
        $cards = PublicCache::remember('home:v3', 60, fn () => $this->homeCards());

        return \App\Services\PublicSeo::render('public/Home', $cards + [
            'navCategories' => fn () => $this->navCategories(),
        ]);
    }

    private function homeCards(): array
    {
        $columns = [
            'articles.id', 'articles.title', 'articles.slug', 'articles.excerpt',
            'articles.featured_image', 'articles.views', 'articles.published_at',
        ];
        $cardData = static function (Article $article) {
            $card = $article->setAppends(['featured_image_url'])->makeHidden(['featured_image', 'pivot'])->toArray();
            $card['variants'] = app(NewsImages::class)->info($article->featured_image);

            return $card;
        };

        $latest = $this->articleCards()->select($columns)
            ->with('categories:id,name,color,slug')
            ->limit(6)
            ->get()
            ->map($cardData);

        $trending = $this->articleCards()->select($columns)
            ->with('categories:id,name,color,slug')
            ->reorder('views', 'desc')
            ->limit(10)
            ->get()
            ->map($cardData);

        $editorPicks = $this->articleCards()->select($columns)
            ->with('categories:id,name,color,slug')
            ->reorder()->inRandomOrder()
            ->limit(4)
            ->get()
            ->map($cardData);

        // Load the top four articles per category in one eager-load query.
        $categoryGroups = Category::active()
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

        return array_map(fn ($cards) => $cards->toArray(), compact('latest', 'trending', 'editorPicks', 'categoryGroups'));
    }

    // ─── Article Detail ───────────────────────────────────────────────────────

    public function show(Article $article): Response
    {
        abort_unless($article->status === 'published' && $article->published_at?->lte(now()), 404);

        Article::withoutTimestamps(fn () => $article->increment('views'));
        $article->load(['author:id,name', 'categories:id,name,color,slug', 'tags:id,name,slug', 'meta']);

        $catIds  = $article->categories->pluck('id');
        $related = PublicCache::remember('related:'.$article->id, 90, fn () => $this->articleCards()
            ->with('categories:id,name,color,slug')
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $catIds))
            ->where('id', '!=', $article->id)
            ->limit(4)
            ->get()->map(fn (Article $a) => $this->articleCardData($a))->all());

        $trendingSidebar = PublicCache::remember('popular', 60, fn () => $this->articleCards()
            ->reorder('views', 'desc')
            ->limit(7)
            ->get()->map(fn (Article $a) => $this->articleCardData($a))->all());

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

        // The editor also stores the raw featured image path as a default OG image.
        $custom = trim((string) $article->meta?->og_image);
        $image = $custom && $custom !== $article->featured_image
            ? $custom
            : (trim((string) $article->thumbnail) ?: ($article->featured_image_url ?: '/logo5.png'));
        if (str_starts_with($image, '//')) {
            $image = request()->getScheme().':'.$image;
        } elseif (! Str::startsWith($image, ['https://', 'http://', '/', 'storage/'])) {
            $image = 'storage/'.$image;
        }
        $summary = trim((string) $article->meta?->meta_description) ?: (trim((string) $article->excerpt) ?: $article->content);

        $preview = [
            'title' => trim((string) $article->meta?->meta_title) ?: $article->title,
            'description' => Str::of(html_entity_decode(strip_tags($summary), ENT_QUOTES | ENT_HTML5, 'UTF-8'))->squish()->limit(200)->toString(),
            'image' => url($image),
            'url' => url(trim((string) $article->meta?->canonical_url) ?: request()->url()),
            'site' => config('app.name'),
        ];

        // Give WhatsApp a fresh link only when the preview metadata changes.
        $version = substr(hash('sha256', json_encode($preview, JSON_THROW_ON_ERROR)), 0, 12);

        return \App\Services\PublicSeo::render('public/ArticleShow', [
            'preview' => $preview,
            'whatsappUrl' => url()->query(request()->url(), ['preview' => $version]),
            'article'       => array_merge($article->toArray(), [
                'word_count' => $article->word_count,
                'variants' => app(NewsImages::class)->info($article->featured_image),
                'author_slug' => $article->author ? $this->authorSlug($article->author) : null,
            ]),
            'related'       => $related,
            'trending'      => collect($trendingSidebar)->where('id', '!=', $article->id)->take(6)->values(),
            'navCategories' => fn () => $this->navCategories(),
            'comments'      => $comments,
            'commentsCount' => Comment::approved()->where('article_id', $article->id)->count(),
        ]);
    }

    // ─── Category Page ────────────────────────────────────────────────────────

    public function category(Request $request, Category $category): Response
    {
        abort_unless($category->is_active, 404);

        $articles = $this->articleCards()
            ->with(['author:id,name', 'categories:id,name,color,slug'])
            ->whereHas('categories', fn ($q) => $q->where('categories.id', $category->id))
            ->when($request->get('tag'), fn ($q, $slug) => $q->whereHas('tags', fn ($tq) => $tq->where('slug', $slug)))
            ->when($request->get('sort') === 'popular', fn ($q) => $q->reorder('views', 'desc'))
            ->when($request->get('sort') === 'oldest',  fn ($q) => $q->reorder('published_at', 'asc'))
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Article $a) => $this->articleCardData($a));

        $category->load(['parent:id,name,slug', 'children' => fn ($q) => $q->where('is_active', true)->orderBy('order')]);

        $sidebar = PublicCache::remember('category:'.$category->id, 90, fn () => $this->categorySidebar($category));

        return \App\Services\PublicSeo::render('public/Category', $sidebar + [
            'category' => $category,
            'articles' => $articles,
            'filters' => $request->only(['sort', 'tag']),
            'navCategories' => fn () => $this->navCategories(),
        ]);
    }

    private function categorySidebar(Category $category): array
    {
        // Trending articles in this category (sidebar)
        $trending = $this->articleCards()
            ->with('categories:id,name,color,slug')
            ->whereHas('categories', fn ($q) => $q->where('categories.id', $category->id))
            ->reorder('views', 'desc')
            ->limit(6)
            ->get()
            ->map(fn (Article $a) => $this->articleCardData($a));

        // Other active root categories (sidebar)
        $otherCategories = Category::active()
            ->whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->withCount(['articles' => fn ($q) => $q->where('status', 'published')->where('published_at', '<=', now())])
            ->orderByDesc('articles_count')
            ->limit(10)
            ->get(['id', 'name', 'slug', 'color', 'icon']);

        return [
            'tags' => Tag::query()
                ->whereHas('articles', fn ($q) => $q->whereHas('categories', fn ($cq) => $cq->where('categories.id', $category->id)))
                ->orderBy('name')
                ->limit(30)
                ->get(['id', 'name', 'slug'])->toArray(),
            'trending' => $trending->all(),
            'otherCategories' => $otherCategories->toArray(),
        ];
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

        return \App\Services\PublicSeo::render('public/Tag', [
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
        $sidebar = PublicCache::remember('author:'.$author->id, 90, fn () => $this->authorSidebar($author));

        return \App\Services\PublicSeo::render('public/Author', [
            'author' => [
                'id'      => $author->id,
                'name'    => $author->name,
                'slug'    => $this->authorSlug($author),
                'bio'     => $author->bio ?? '',
                'joined'  => $author->created_at?->format('M Y'),
            ],
            'stats' => [
                'total_articles' => $totalArticles,
                'total_views'    => $sidebar['totalViews'],
            ],
            'mostRead'         => $sidebar['mostRead'],
            'authorCategories' => $sidebar['authorCategories'],
            'articles'         => $articles,
            'filters'          => $request->only(['sort']),
            'navCategories'    => fn () => $this->navCategories(),
        ]);
    }

    private function authorSidebar(User $author): array
    {
        $totalViews = Article::published()->where('user_id', $author->id)->sum('views');

        // Top 5 most-read articles (sidebar)
        $mostRead = $this->articleCards()
            ->with(['categories:id,name,color,slug'])
            ->where('user_id', $author->id)
            ->reorder('views', 'desc')
            ->limit(5)
            ->get()
            ->map(fn (Article $a) => $this->articleCardData($a));

        // Categories the author writes in most
        $authorCategories = \App\Models\Category::whereHas('articles', fn ($q) => $q->where('status', 'published')->where('published_at', '<=', now())->where('user_id', $author->id))
            ->withCount(['articles' => fn ($q) => $q->where('status', 'published')->where('published_at', '<=', now())->where('user_id', $author->id)])
            ->orderByDesc('articles_count')
            ->limit(8)
            ->get(['id', 'name', 'slug', 'color', 'icon']);

        return ['totalViews' => (int) $totalViews, 'mostRead' => $mostRead->all(), 'authorCategories' => $authorCategories->toArray()];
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

        return \App\Services\PublicSeo::render('public/Search', [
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
                'description' => 'Tejyug News delivers timely, factual, and independent journalism across politics, tech, business, sports, and world affairs.',
                'content' => [
                    'We are a digital-first newsroom focused on clarity, speed, and trust.',
                    'Our editorial workflow is designed to verify sources before publishing.',
                    'We cover stories that matter with context, not just headlines.',
                ],
            ],
            'contact-us' => [
                'title' => 'Contact Us',
                'description' => 'Contact Tejyug News about our coverage, advertising or technical support.',
                'content' => filter_var(config('publication.email'), FILTER_VALIDATE_EMAIL)
                    ? [config('publication.email')]
                    : [
                        'Editorial: editor@newsportal.com',
                        'Advertising: ads@newsportal.com',
                        'General Inquiries: support@newsportal.com',
                    ],
            ],
            'privacy-policy' => [
                'title' => 'Privacy Policy',
                'description' => 'How we collect, process, and protect your data while using Tejyug News.',
                'content' => [
                    'We collect minimal analytics and account data required to operate the service.',
                    'We do not sell personal data to third parties.',
                    'You can request account data export or deletion at any time.',
                ],
            ],
            'terms-and-conditions' => [
                'title' => 'Terms & Conditions',
                'description' => 'Rules for using the Tejyug News website, content, and services.',
                'content' => [
                    'Content is provided for informational purposes.',
                    'Unauthorized scraping and republication are prohibited.',
                    'Use of the platform implies acceptance of these terms.',
                ],
            ],
        ];

        abort_unless(isset($pages[$slug]), 404);

        return \App\Services\PublicSeo::render('public/StaticPage', [
            'page' => array_merge(['slug' => $slug], $pages[$slug]),
            'navCategories' => fn () => $this->navCategories(),
        ]);
    }

    // ─── Helper ───────────────────────────────────────────────────────────────

    private function navCategories(): array
    {
        return PublicCache::remember('navigation', 900, fn () => $this->navigationTree());
    }

    private function navigationTree(): array
    {
        $categories = Category::active()
            ->whereNull('parent_id')
            ->with('activeChildren')
            ->orderBy('order')
            ->get(['id', 'name', 'slug', 'color', 'icon']);

        return $this->mapCategoryChildren($categories);
    }

    /**
     * Recursively map 'activeChildren' → 'children' for frontend consumption.
     */
    private function mapCategoryChildren(\Illuminate\Support\Collection $categories): array
    {
        return $categories->map(function (Category $cat) {
            $data = [
                'id'    => $cat->id,
                'name'  => $cat->name,
                'slug'  => $cat->slug,
                'color' => $cat->color,
                'icon'  => $cat->icon,
            ];

            $children = $cat->relationLoaded('activeChildren')
                ? $cat->activeChildren
                : collect();

            $data['children'] = $children->isNotEmpty()
                ? $this->mapCategoryChildren($children)
                : [];

            return $data;
        })->all();
    }

    private function articleCards(): Builder
    {
        return Article::published()->select(self::CARD_COLUMNS);
    }

    private function articleCardData(Article $article): array
    {
        // Eager loading the homepage category groups adds a pivot to each article.
        return $article->makeHidden('pivot')->toArray() + ['variants' => app(NewsImages::class)->info($article->featured_image)];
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
