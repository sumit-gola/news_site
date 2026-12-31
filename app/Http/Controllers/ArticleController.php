<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\ArticleMeta;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Tag;
use App\Models\User;
use App\Services\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    private const LIST_COLUMNS = [
        'id', 'user_id', 'title', 'slug', 'excerpt', 'thumbnail', 'featured_image',
        'status', 'views', 'published_at', 'updated_at',
    ];

    /**
     * Display a listing of articles (filtered by role and status).
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Article::class);

        /** @var User $user */
        $user = $request->user();
        $query = Article::managedBy($user);

        // Role-based filtering
        $this->applyListingFilters($query, $request);

        $summary = $this->listingSummary($query);

        $articles = $query
            ->select(self::LIST_COLUMNS)
            ->with(['author:id,name', 'categories:id,name', 'tags:id,name'])
            ->when($request->status, fn ($builder) => $builder->where('status', $request->status))
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Article $article) => $this->serializeArticleForManagement($article, $user));

        return Inertia::render('articles/Index', [
            'articles'   => $articles,
            'filters'    => $request->only(['search', 'status', 'author_id', 'category_id', 'tag_id']),
            'statuses'   => ['draft', 'pending', 'published', 'rejected'],
            'summary'    => $summary,
            'authors' => User::when(! $user->canViewAllArticles(), fn ($q) => $q->whereKey($user->id))->whereHas('articles')->orderBy('name')->get(['id', 'name']),
            'categories' => Category::active()->with('children')->orderBy('order')->get(),
            'tags'       => Tag::orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Display admin article management table (all articles + filters).
     */
    public function adminIndex(Request $request): Response
    {
        $this->authorize('viewAny', Article::class);

        /** @var User $user */
        $user = $request->user();

        $query = $this->applyListingFilters(Article::managedBy($user), $request)
            ->when($request->from_date, fn ($builder) => $builder->whereDate('updated_at', '>=', $request->from_date))
            ->when($request->to_date, fn ($builder) => $builder->whereDate('updated_at', '<=', $request->to_date));

        $summary = $this->listingSummary($query);

        $perPage = in_array((int) $request->per_page, [10, 20, 50, 100]) ? (int) $request->per_page : 20;

        $sortMap = [
            'updated_at_desc'   => ['updated_at', 'desc'],
            'updated_at_asc'    => ['updated_at', 'asc'],
            'published_at_desc' => ['published_at', 'desc'],
            'views_desc'        => ['views', 'desc'],
            'title_asc'         => ['title', 'asc'],
        ];
        [$sortCol, $sortDir] = $sortMap[$request->sort ?? ''] ?? ['updated_at', 'desc'];

        $articles = $query
            ->select(self::LIST_COLUMNS)
            ->with(['author:id,name', 'meta:id,article_id,read_time,word_count', 'categories:id,name'])
            ->when($request->status, fn ($builder) => $builder->where('status', $request->status))
            ->orderBy($sortCol, $sortDir)
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (Article $article) => $this->serializeArticleForManagement($article, $user));

        return Inertia::render('admin/articles/index', [
            'articles'   => $articles,
            'filters'    => $request->only(['search', 'status', 'author_id', 'category_id', 'tag_id', 'from_date', 'to_date', 'sort', 'per_page']),
            'statuses'   => ['draft', 'pending', 'published', 'rejected'],
            'summary'    => $summary,
            'authors' => User::when(! $user->canViewAllArticles(), fn ($q) => $q->whereKey($user->id))->orderBy('name')->get(['id', 'name']),
            'categories' => Category::active()->orderBy('order')->get(['id', 'name']),
            'tags'       => Tag::orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Show the form for creating a new article.
     */
    public function create(): Response
    {
        $this->authorize('create', Article::class);

        return Inertia::render('articles/Create', [
            'article'    => null,
            'categories' => Category::active()->whereNull('parent_id')->with('children.children')->orderBy('order')->get(),
            'tags'       => Tag::orderBy('name')->get(['id', 'name', 'slug']),
            'languages'  => ['en' => 'English', 'hi' => 'हिंदी'],
        ]);
    }

    public function checkHeadline(Request $request): JsonResponse
    {
        $data = $request->validate(['title' => 'required|string|max:255', 'id' => 'nullable|integer']);
        $editing = isset($data['id']) ? Article::findOrFail($data['id']) : null;
        if ($editing) {
            $this->authorize('update', $editing);
        } else {
            $this->authorize('create', Article::class);
        }

        $duplicate = Article::published()->reorder()
            ->when($editing, fn ($q) => $q->whereKeyNot($editing->id))
            ->where(fn ($q) => $q->where('title', $data['title'])
                ->orWhereHas('meta', fn ($meta) => $meta->where('meta_title', $data['title'])))
            ->exists();

        return response()->json(['duplicate' => $duplicate]);
    }

    public function preview(Request $request): JsonResponse
    {
        $this->authorize('create', Article::class);

        $validated = $request->validate([
            'content' => ['nullable', 'string'],
            'content_format' => ['sometimes', 'in:markdown,html'],
        ]);

        $content = $validated['content'] ?? '';

        return response()->json([
            'html' => HtmlSanitizer::clean(
                ($validated['content_format'] ?? 'markdown') === 'html' ? $content : $this->renderMarkdown($content)
            ),
        ]);
    }

    public function previewEdit(Request $request, Article $article): JsonResponse
    {
        $this->authorize('update', $article);

        $validated = $request->validate(['content' => ['nullable', 'string']]);

        return response()->json([
            'html' => HtmlSanitizer::clean($validated['content'] ?? ''),
        ]);
    }

    /**
     * Store a newly created article in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', Article::class);

        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate($this->articleRules());

        if (($validated['content_format'] ?? null) === 'markdown') {
            $validated['content'] = $this->renderMarkdown($validated['content']);
        }

        // Store uploaded images
        $thumbnailPath    = $this->storeImage($request->file('thumbnail'));
        $featuredPath     = $this->storeImage($request->file('featured_image'), $validated['featured_image'] ?? null);
        $useThumbnail     = filter_var($validated['use_thumbnail_as_featured'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($useThumbnail && $thumbnailPath) {
            $featuredPath = $thumbnailPath;
        }

        $validated['thumbnail']      = $thumbnailPath;
        $validated['featured_image'] = $featuredPath;

        // Create the article
        $article = Article::create([
            'user_id'        => $user->id,
            ...$this->buildArticlePayload($validated),
            'status'         => 'draft',
        ]);

        // Create metadata
        ArticleMeta::create(array_merge(
            ['article_id' => $article->id],
            $this->buildMetaPayload($validated, $article->excerpt),
        ));

        // Attach categories if provided
        if (!empty($validated['category_ids'])) {
            $article->categories()->attach($validated['category_ids']);
        }

        // Attach tags if provided
        $this->syncTags($article, $validated['tag_names'] ?? null);

        ActivityLog::record('created', 'created', $article);

        if (! $user->can('update', $article)) {
            return to_route($user->can('viewAny', Article::class) ? 'articles.index' : 'dashboard')->with('success', 'Draft saved.');
        }

        return redirect()->route('articles.edit', $article)->with('success', 'Article created successfully. Edit and submit for review.');
    }

    /**
     * Display the specified article.
     */
    public function show(Article $article): Response
    {
        $this->authorize('view', $article);

        if ($article->isPublished()) {
            Article::withoutTimestamps(fn () => $article->increment('views'));
        }

        $comments = auth()->user()->hasPermission('comments.manage') ? Comment::withTrashed()
            ->where('article_id', $article->id)
            ->with(['user:id,name', 'parent:id,body,guest_name,user_id'])
            ->orderBy('created_at')
            ->get()
            ->map(fn (Comment $c) => [
                'id'              => $c->id,
                'body'            => $c->body,
                'status'          => $c->status,
                'author_name'     => $c->author_name,
                'author_initials' => $c->author_initials,
                'guest_email'     => $c->guest_email,
                'parent_id'       => $c->parent_id,
                'parent_body'     => $c->parent ? Str::limit($c->parent->body, 50) : null,
                'user'            => $c->user ? ['id' => $c->user->id, 'name' => $c->user->name] : null,
                'created_at'      => $c->created_at?->toISOString(),
                'deleted_at'      => $c->deleted_at?->toISOString(),
            ]) : [];

        return Inertia::render('articles/Show', [
            'article'  => $this->serializeArticleForManagement($article->load(['author:id,name', 'meta', 'categories', 'tags', 'approvedBy:id,name']), auth()->user()),
            'comments' => $comments,
        ]);
    }

    /**
     * Show the form for editing the specified article.
     */
    public function edit(Article $article): Response
    {
        $this->authorize('update', $article);

        return Inertia::render('articles/Edit', [
            'article'    => $article->load(['meta', 'categories', 'tags']),
            'categories' => Category::active()->whereNull('parent_id')->with('children.children')->orderBy('order')->get(),
            'tags'       => Tag::orderBy('name')->get(['id', 'name', 'slug']),
            'languages'  => ['en' => 'English', 'hi' => 'हिंदी'],
        ]);
    }

    /**
     * Update the specified article in storage.
     */
    public function update(Request $request, Article $article)
    {
        $this->authorize('update', $article);

        $validated = $request->validate($this->articleRules($article));

        // Store uploaded images (preserve existing if no new file uploaded)
        $thumbnailPath = $this->storeImage($request->file('thumbnail'), $validated['thumbnail'] ?? $article->thumbnail);
        $featuredPath  = $this->storeImage($request->file('featured_image'), $validated['featured_image'] ?? $article->featured_image);
        $useThumbnail  = filter_var($validated['use_thumbnail_as_featured'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($useThumbnail && $thumbnailPath) {
            $featuredPath = $thumbnailPath;
        }

        $validated['thumbnail']      = $thumbnailPath;
        $validated['featured_image'] = $featuredPath;

        // Update article
        $article->update($this->buildArticlePayload($validated, $article));

        // Update metadata
        $article->meta()->updateOrCreate([], $this->buildMetaPayload($validated, $article->excerpt));

        // Sync categories
        if (isset($validated['category_ids'])) {
            $article->categories()->sync($validated['category_ids']);
        }

        // Sync tags
        $this->syncTags($article, $validated['tag_names'] ?? null);

        \App\Services\PublicCache::invalidate();
        ActivityLog::record('updated', 'updated', $article);

        return back()->with('success', 'Article updated successfully.');
    }

    /**
     * Delete the specified article (soft delete).
     */
    public function destroy(Article $article)
    {
        $this->authorize('delete', $article);

        ActivityLog::record('deleted', 'deleted', $article);

        $article->delete();

        return back()->with('success', 'Article deleted successfully.');
    }

    /**
     * Submit an article for approval.
     */
    public function submit(Article $article)
    {
        $this->authorize('submitForApproval', $article);

        if (! in_array($article->status, ['draft', 'rejected'], true)) {
            return back()->with('error', 'Only drafts and rejected articles can be submitted.');
        }

        if (!$article->categories()->exists()) {
            return back()->with('error', 'Add at least one category before submitting for review.');
        }

        $article->update(['status' => 'pending']);

        ActivityLog::record('submitted for review', 'submitted for review', $article);

        return back()->with('success', 'Article submitted for review.');
    }

    /**
     * Approve a pending article.
     */
    public function approve(Request $request, Article $article)
    {
        $this->authorize('approve', $article);

        /** @var User $user */
        $user = $request->user();

        if (!$article->isPending()) {
            return back()->with('error', 'Only pending articles can be approved.');
        }

        $article->update([
            'status'       => 'published',
            'approved_by'  => $user->id,
            'published_at' => now(),
        ]);

        ActivityLog::record('approved', 'approved', $article);

        return back()->with('success', 'Article approved and published successfully.');
    }

    /**
     * Reject a pending article.
     */
    public function reject(Article $article)
    {
        $this->authorize('reject', $article);

        if (!$article->isPending()) {
            return back()->with('error', 'Only pending articles can be rejected.');
        }

        $article->update(['status' => 'rejected']);

        ActivityLog::record('rejected', 'rejected', $article);

        return back()->with('success', 'Article rejected.');
    }

    /**
     * Publish an authorized article.
     */
    public function publish(Request $request, Article $article)
    {
        $this->authorize('publish', $article);

        /** @var User $user */
        $user = $request->user();

        if ($article->isPublished()) {
            return back()->with('error', 'Article is already published.');
        }

        $article->update([
            'status'       => 'published',
            'approved_by'  => $user->id,
            'published_at' => now(),
        ]);

        ActivityLog::record('published', 'published', $article);

        return back()->with('success', 'Article published successfully.');
    }

    /**
     * Apply bulk action on admin article listing.
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['publish', 'approve', 'reject', 'pending', 'draft', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:articles,id'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $action = $validated['action'];
        $articles = Article::query()->whereIn('id', $validated['ids'])->get();
        $ability = match ($action) {
            'draft', 'pending' => 'publish',
            default => $action,
        };
        foreach ($articles as $article) {
            $this->authorize($ability, $article);
        }
        $count = 0;

        foreach ($articles as $article) {
            switch ($action) {
                case 'publish':
                case 'approve':
                    $article->update([
                        'status' => 'published',
                        'approved_by' => $user->id,
                        'published_at' => now(),
                    ]);
                    ActivityLog::record('published', 'bulk published', $article, ['bulk' => true]);
                    $count++;
                    break;

                case 'reject':
                    $article->update([
                        'status' => 'rejected',
                        'approved_by' => null,
                        'published_at' => null,
                    ]);
                    ActivityLog::record('rejected', 'bulk rejected', $article, ['bulk' => true]);
                    $count++;
                    break;

                case 'pending':
                    $article->update([
                        'status' => 'pending',
                        'approved_by' => null,
                        'published_at' => null,
                    ]);
                    ActivityLog::record('submitted for review', 'bulk moved to pending', $article, ['bulk' => true]);
                    $count++;
                    break;

                case 'draft':
                    $article->update([
                        'status' => 'draft',
                        'approved_by' => null,
                        'published_at' => null,
                    ]);
                    ActivityLog::record('updated', 'bulk moved to draft', $article, ['bulk' => true]);
                    $count++;
                    break;

                case 'delete':
                    $article->delete();
                    ActivityLog::record('deleted', 'bulk deleted', $article, ['bulk' => true]);
                    $count++;
                    break;
            }
        }

        $messages = [
            'publish' => "{$count} article(s) published.",
            'approve' => "{$count} article(s) approved and published.",
            'reject' => "{$count} article(s) rejected.",
            'pending' => "{$count} article(s) moved to pending review.",
            'draft' => "{$count} article(s) moved to draft.",
            'delete' => "{$count} article(s) deleted.",
        ];

        return back()->with('success', $messages[$action] ?? 'Bulk action completed.');
    }

    private function articleRules(?Article $article = null): array
    {
        $slugRule = Rule::unique('articles', 'slug');
        if ($article !== null) {
            $slugRule->ignore($article->id);
        }

        return [
            'title'                      => ['required', 'string', 'max:255'],
            'slug'                       => ['nullable', 'string', 'max:255', $slugRule],
            'excerpt'                    => ['sometimes', 'required', 'string', 'max:500'],
            'content'                    => ['required', 'string'],
            ...($article === null ? ['content_format' => ['sometimes', 'in:markdown']] : []),
            'thumbnail'                  => ['nullable'],
            'featured_image'             => ['nullable'],
            'use_thumbnail_as_featured'  => ['nullable', 'boolean'],
            'language' => ['nullable', 'in:en,hi'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'noindex' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description'           => ['nullable', 'string', 'max:160'],
            'meta_keywords'              => ['nullable', 'string'],
            'og_image'                   => ['nullable', 'string'],
            'canonical_url'              => ['nullable', 'url'],
            'published_at'               => ['nullable', 'date'],
            'category_ids'               => ['nullable', 'array'],
            'category_ids.*'             => ['integer', 'exists:categories,id'],
            'tag_names'                  => ['nullable', 'array'],
            'tag_names.*'                => ['string', 'max:50'],
        ];
    }

    private function applyListingFilters(Builder $query, Request $request): Builder
    {
        return $query
            ->when($request->search, function ($builder) use ($request) {
                $search = trim((string) $request->search);

                $builder->where(function ($searchQuery) use ($search) {
                    $searchQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            })
            ->when($request->author_id, fn ($builder) => $builder->where('user_id', $request->author_id))
            ->when($request->category_id, fn ($builder) => $builder->whereHas('categories', fn ($categoryQuery) => $categoryQuery->where('categories.id', $request->category_id)))
            ->when($request->tag_id, fn ($builder) => $builder->whereHas('tags', fn ($tagQuery) => $tagQuery->where('tags.id', $request->tag_id)));
    }

    private function listingSummary(Builder $query): array
    {
        $counts = (clone $query)->toBase()->selectRaw(
            'count(*) as total,
             count(case when status = ? then 1 end) as draft,
             count(case when status = ? then 1 end) as pending,
             count(case when status = ? then 1 end) as published,
             count(case when status = ? then 1 end) as rejected',
            ['draft', 'pending', 'published', 'rejected'],
        )->first();

        return [
            'total'     => (int) $counts->total,
            'draft'     => (int) $counts->draft,
            'pending'   => (int) $counts->pending,
            'published' => (int) $counts->published,
            'rejected'  => (int) $counts->rejected,
        ];
    }

    private function renderMarkdown(string $content): string
    {
        return Str::markdown($content, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }

    private function buildArticlePayload(array $validated, ?Article $article = null): array
    {
        $content = HtmlSanitizer::clean($validated['content']);
        $excerpt = $validated['excerpt'] ?? $article?->excerpt;

        if ($excerpt === null || trim($excerpt) === '') {
            $separated = preg_replace('~</(?:p|h[1-6]|li|div|blockquote|pre)>|<br\b[^>]*>~i', '$0 ', $content);
            $plainText = html_entity_decode(strip_tags($separated ?? $content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $excerpt = Str::limit(Str::squish($plainText), 300);
        }

        return [
            'title'          => trim($validated['title']),
            'slug'           => $this->resolveSlug($validated, $article),
            'excerpt'        => trim($excerpt),
            'content'        => $content,
            'thumbnail'      => $this->normalizeOptionalValue($validated['thumbnail'] ?? null),
            'featured_image' => $this->normalizeOptionalValue($validated['featured_image'] ?? null),
            'published_at'   => $validated['published_at'] ?? null,
        ];
    }

    /**
     * Store an uploaded image file and return its storage path.
     * If a string URL is provided instead of a file, return it as-is.
     * Returns null when neither is present.
     */
    private function storeImage(?UploadedFile $file, mixed $fallbackUrl = null): ?string
    {
        if ($file instanceof UploadedFile && $file->isValid()) {
            return $file->store('articles', 'public');
        }

        if (is_string($fallbackUrl) && $fallbackUrl !== '') {
            return $fallbackUrl;
        }

        return null;
    }

    /**
     * Build the persisted metadata payload from validated form input.
     */
    private function buildMetaPayload(array $validated, ?string $excerpt): array
    {
        $metaTitle = $this->normalizeOptionalValue($validated['meta_title'] ?? null);
        if ($metaTitle === null) {
            $metaTitle = trim($validated['title']);
        }

        $metaDescription = $this->normalizeOptionalValue($validated['meta_description'] ?? null);
        if ($metaDescription === null) {
            $metaDescription = Str::limit(trim($excerpt ?? ''), 160, '');
        }

        return [
            ...array_intersect_key($validated, array_flip(['language', 'image_alt', 'noindex'])),
            'meta_title'       => $metaTitle,
            'meta_description' => $metaDescription,
            'meta_keywords'    => $this->normalizeOptionalValue($validated['meta_keywords'] ?? null),
            'og_image'         => $this->normalizeOptionalValue($validated['og_image'] ?? ($validated['featured_image'] ?? null)),
            'canonical_url'    => $this->normalizeOptionalValue($validated['canonical_url'] ?? null),
        ];
    }

    /**
     * Resolve the canonical slug for create and update flows.
     */
    private function resolveSlug(array $validated, ?Article $article = null): string
    {
        if (!empty($validated['slug'])) {
            return $this->generateUniqueSlug($validated['slug'], $article?->id);
        }

        if ($article !== null && $article->title === $validated['title'] && !empty($article->slug)) {
            return $article->slug;
        }

        return $this->generateUniqueSlug($validated['title'], $article?->id);
    }

    /**
     * Generate a unique slug for the article.
     */
    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $slug = Str::slug($title);
        $originalSlug = $slug;
        $count = 1;

        while (Article::where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = "{$originalSlug}-{$count}";
            $count++;
        }

        return $slug;
    }

    /**
     * Normalize optional string values before persistence.
     */
    private function normalizeOptionalValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim($value);

        return $normalized === '' ? null : $normalized;
    }

    /**
     * Serialize a managed article row with explicit UI permissions.
     */
    private function serializeArticleForManagement(Article $article, User $user): array
    {
        return array_merge($article->toArray(), [
            'permissions' => [
                'view'    => $user->can('view', $article),
                'update'  => $user->can('update', $article),
                'delete'  => $user->can('delete', $article),
                'submit'  => $user->can('submitForApproval', $article),
                'approve' => $user->can('approve', $article),
                'reject'  => $user->can('reject', $article),
                'publish' => $user->can('publish', $article),
            ],
        ]);
    }

    /**
     * Sync article tags, creating tags that do not exist yet.
     */
    private function syncTags(Article $article, ?array $tagNames): void
    {
        if (empty($tagNames)) {
            $article->tags()->sync([]);
            return;
        }

        $tagIds = collect($tagNames)
            ->filter(fn ($name) => is_string($name) && trim($name) !== '')
            ->map(fn ($name) => trim($name))
            ->unique()
            ->map(function (string $name) {
                $tag = Tag::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name],
                );

                if ($tag->name !== $name) {
                    $tag->update(['name' => $name]);
                }

                return $tag->id;
            })
            ->values()
            ->all();

        $article->tags()->sync($tagIds);
    }
}
