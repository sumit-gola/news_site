<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('homepage category cards keep the latest four published articles without loading article bodies', function () {
    $author = User::factory()->create(['name' => 'News Author']);
    $category = Category::create(['name' => 'News', 'slug' => 'news']);
    $secondCategory = Category::create(['name' => 'More News', 'slug' => 'more-news', 'order' => 1]);

    $child = Category::create(['name' => 'Local', 'slug' => 'local', 'parent_id' => $category->id]);
    Category::create(['name' => 'City', 'slug' => 'city', 'parent_id' => $child->id]);

    foreach (range(1, 7) as $day) {
        $story = $author->articles()->create([
            'title' => "Story {$day}",
            'slug' => "story-{$day}",
            'excerpt' => "Excerpt for story {$day}.",
            'content' => '<p>Full story body.</p>',
            'status' => 'published',
            'published_at' => now()->subDays(8 - $day),
        ]);

        $story->categories()->attach($category);

        if ($day === 7) {
            $story->categories()->attach($secondCategory);
        }
    }

    $draft = $author->articles()->create([
        'title' => 'Draft',
        'slug' => 'draft',
        'content' => '<p>Draft body.</p>',
        'published_at' => now(),
    ]);
    $draft->categories()->attach($category);

    Article::where('slug', 'story-1')->update(['views' => 100]);
    DB::enableQueryLog();
    $response = $this->get(route('home'))->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('public/Home')
        ->has('latest', 6)
        ->where('latest.0.slug', 'story-7')
        ->where('latest.0.excerpt', 'Excerpt for story 7.')
        ->where('latest.5.slug', 'story-2')
        ->missing('featured')
        ->missing('latest.0.thumbnail_url')
        ->missing('editorPicks')
        ->where('navCategories.0.children.0.children.0.slug', 'city')
        ->missing('categoryGroups')
        ->where('trending.0.slug', 'story-1')
        ->missing('trending.0.categories')
        ->missing('trending.0.excerpt'));

    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    expect($queries)->toHaveCount(5); // Includes one ordered lookup for the page menu.

    $response->assertInertia(fn (Assert $page) => $page
        ->reloadOnly('editorPicks', fn (Assert $block) => $block
            ->has('editorPicks', 4)
            ->missing('latest')
            ->missing('categoryGroups'))
        ->reloadOnly('categoryGroups', fn (Assert $block) => $block
            ->missing('editorPicks')
            ->missing('trending')
            ->has('categoryGroups', 2)
            ->has('categoryGroups.0.articles', 4)
            ->where('categoryGroups.0.articles.0.slug', 'story-7')
            ->where('categoryGroups.0.articles.3.slug', 'story-4')
            ->where('categoryGroups.1.articles.0.slug', 'story-7')
            ->missing('categoryGroups.0.articles.0.content')
            ->missing('categoryGroups.0.articles.0.pivot')));

    $this->get(route('public.search', ['q' => 'Story 5']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Search')
            ->where('results.total', 1)
            ->where('results.data.0.author.name', $author->name)
            ->missing('results.data.0.content'));
});

test('article detail preserves bylines, approved threads and the synchronous view count', function () {
    $author = User::factory()->create(['name' => 'News Author']);
    $article = $author->articles()->create([
        'title' => 'Story',
        'slug' => 'story',
        'content' => '<p>Full story body.</p>',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $comment = Comment::create([
        'article_id' => $article->id,
        'guest_name' => 'Reader',
        'body' => 'An approved comment.',
        'status' => 'approved',
    ]);
    foreach (['approved', 'pending'] as $status) {
        Comment::create([
            'article_id' => $article->id,
            'parent_id' => $comment->id,
            'user_id' => $author->id,
            'body' => "A {$status} reply.",
            'status' => $status,
        ]);
    }

    $this->get(route('news.show', $article->slug))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('public/ArticleShow')
        ->where('article.content', $article->content)
        ->where('article.author_slug', "news-author-{$author->id}")
        ->where('article.views', 1)
        ->has('comments', 1)
        ->has('comments.0.replies', 1)
        ->where('comments.0.replies.0.author_name', $author->name)
        ->where('commentsCount', 2));

    $this->get(route('public.author.show', "news-author-{$author->id}"))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Author')
            ->where('stats.total_articles', 1)
            ->where('stats.total_views', 1)
            ->missing('articles.data.0.content'));

    expect($article->fresh()->views)->toBe(1);
});

test('editorial listing keeps summary counts independent of the active status filter and remains admin-only', function () {
    $admin = User::factory()->create();
    $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    $admin->assignRole('admin');

    foreach (['draft', 'pending', 'published', 'rejected'] as $status) {
        Article::create([
            'user_id' => $admin->id,
            'title' => "Story {$status}",
            'slug' => "story-{$status}",
            'content' => '<p>Full story body.</p>',
            'status' => $status,
        ]);
    }

    $this->actingAs(User::factory()->create())->get(route('admin.articles.index'))->assertForbidden();
    $this->actingAs($admin)
        ->get(route('admin.articles.index', ['status' => 'pending']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/articles/index')
            ->where('summary', ['total' => 4, 'draft' => 1, 'pending' => 1, 'published' => 1, 'rejected' => 1])
            ->has('articles.data', 1)
            ->where('articles.data.0.status', 'pending')
            ->where('articles.data.0.permissions.approve', true)
            ->missing('articles.data.0.content'));
});

test('article sidebars reuse rankings but refresh headlines and hide unpublished stories', function () {
    $author = User::factory()->create();
    $category = Category::create(['name' => 'Sports', 'slug' => 'sports']);
    $stories = collect(range(1, 3))->map(function ($i) use ($author, $category) {
        $story = $author->articles()->create([
            'title' => "Story $i",
            'slug' => "story-$i",
            'content' => 'Body',
            'status' => 'published',
            'published_at' => now()->subDays($i),
        ]);
        $story->categories()->attach($category);

        return $story;
    });

    DB::enableQueryLog();
    $this->get(route('news.show', 'story-1'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('related', 2)
        ->where('related.0.slug', 'story-2')
        ->where('related.0.categories.0.slug', 'sports')
        ->missing('related.0.content'));
    $cold = count(DB::getQueryLog());
    DB::disableQueryLog();

    $stories[0]->update(['title' => 'Updated']);
    $stories[2]->update(['status' => 'draft']);
    $category->update(['name' => 'Updated sports']);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('news.show', 'story-2'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('related', 1)
        ->where('related.0.title', 'Updated')
        ->has('trending', 1)
        ->where('trending.0.slug', 'story-1'));
    $warm = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($warm)->toBeLessThan($cold);

    $this->travel(61)->seconds();
    $this->get(route('news.show', 'story-2'))->assertInertia(fn (Assert $page) => $page
        ->where('related.0.categories.0.name', 'Updated sports')
        ->where('article.views', 2));
});
