<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasPermission('analytics.view')) {
            foreach ([
                'articles.view' => 'admin.articles.index',
                'users.view' => 'admin.users.index',
                'roles.view' => 'admin.roles.index',
                'comments.manage' => 'admin.comments.index',
                'pages.manage' => 'pages.index',
                'categories.view' => 'categories.index',
                'media.view' => 'admin.media.index',
                'articles.create' => 'articles.create',
            ] as $permission => $route) {
                if ($user->hasPermission($permission)) {
                    return to_route($route);
                }
            }

            return redirect()->route('home');
        }

        // Article stats
        $totalArticles     = Article::count();
        $publishedArticles = Article::where('status', 'published')->count();
        $pendingArticles   = Article::where('status', 'pending')->count();
        $draftArticles     = Article::where('status', 'draft')->count();
        $rejectedArticles  = Article::where('status', 'rejected')->count();

        // User stats
        $totalUsers  = User::count();
        $activeUsers = User::where('status', 'active')->count();

        // Comment stats
        $totalComments   = Comment::count();
        $pendingComments = Comment::where('status', 'pending')->count();

        // Category & Tag stats
        $totalCategories  = Category::count();
        $activeCategories = Category::where('is_active', true)->count();
        $totalTags        = Tag::count();

        // Recent articles (last 8)
        $recentArticles = Article::with(['author:id,name', 'categories:id,name'])
            ->latest()
            ->take(8)
            ->get(['id', 'title', 'slug', 'status', 'user_id', 'published_at', 'created_at']);

        // Pending articles for review (last 5)
        $pendingReview = Article::with(['author:id,name'])
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get(['id', 'title', 'slug', 'user_id', 'created_at']);

        // Recent comments (last 5 pending)
        $recentComments = Comment::with(['article:id,title,slug', 'user:id,name'])
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get(['id', 'body', 'status', 'guest_name', 'user_id', 'article_id', 'created_at']);

        // Top categories by article count
        $topCategories = Category::withCount(['articles' => fn ($q) => $q->where('status', 'published')])
            ->orderByDesc('articles_count')
            ->take(5)
            ->get(['id', 'name', 'slug', 'color']);

        // Recent activity
        $recentActivity = ActivityLog::with('user:id,name')
            ->latest()
            ->take(8)
            ->get(['id', 'user_id', 'action', 'description', 'created_at']);

        return Inertia::render('dashboard', [
            'stats' => [
                'articles' => [
                    'total'     => $totalArticles,
                    'published' => $publishedArticles,
                    'pending'   => $pendingArticles,
                    'draft'     => $draftArticles,
                    'rejected'  => $rejectedArticles,
                ],
                'users' => [
                    'total'  => $totalUsers,
                    'active' => $activeUsers,
                ],
                'comments' => [
                    'total'   => $totalComments,
                    'pending' => $pendingComments,
                ],
                'categories' => [
                    'total'  => $totalCategories,
                    'active' => $activeCategories,
                ],
                'tags'       => $totalTags,
            ],
            'recentArticles' => $user->hasPermission('articles.view') ? $recentArticles : [],
            'pendingReview'  => $user->hasPermission('articles.view') ? $pendingReview : [],
            'recentComments' => $user->hasPermission('comments.manage') ? $recentComments : [],
            'topCategories'  => $user->hasPermission('categories.view') ? $topCategories : [],
            'recentActivity' => $user->hasPermission('users.view') ? $recentActivity : [],
        ]);
    }
}
