<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing('roles');
            $user->makeHidden('permissions');
            $user->roles->each->makeHidden('permissions');
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'articleAccess' => [
                'view' => $user?->can('viewAny', \App\Models\Article::class) ?? false,
                'create' => $user?->can('create', \App\Models\Article::class) ?? false,
                'all' => $user?->canViewAllArticles() ?? false,
            ],
            'access' => $user?->permissionNames() ?? [],
            'auth' => [
                'user' => $user,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
            ],
            'comments' => fn () => [
                'pendingCount' => $user?->hasPermission('comments.manage') ? $this->pendingCommentCount() : 0,
            ],
            'navPages' => fn () => $request->routeIs('home', 'news.*', 'public.*')
                ? Page::published()->inMenu()->orderBy('order')->orderBy('title')->orderBy('id')
                    ->toBase()->get(['id', 'title', 'slug', 'published_at'])->map(fn ($page) => [
                        'id' => $page->id,
                        'publishedAt' => $page->published_at,
                        'label' => $page->title,
                        'href' => route('public.page.show', $page->slug, false),
                    ])->all()
                : [],
            'navCategories' => fn () => $request->routeIs('public.page.show') ? $this->navCategories() : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    private function pendingCommentCount(): int
    {
        if (!Schema::hasTable('comments')) {
            return 0;
        }

        return Comment::pending()->count();
    }

    private function navCategories(): array
    {
        if (!Schema::hasTable('categories')) {
            return [];
        }

        return Cache::remember('nav_categories_tree:v2', 900, function (): array {
            return Category::query()
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->orderBy('order')
                ->with([
                    'children' => fn ($q) => $q->where('is_active', true)->orderBy('order'),
                    'children.children' => fn ($q) => $q->where('is_active', true)->orderBy('order'),
                    'children.children.children' => fn ($q) => $q->where('is_active', true)->orderBy('order'),
                    'children.children.children.children' => fn ($q) => $q->where('is_active', true)->orderBy('order'),
                ])
                ->get()
                ->toArray();
        });
    }
}
