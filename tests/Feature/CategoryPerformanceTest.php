<?php

use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('category pages reuse sidebar data across filters and keep published results live', function () {
    $category = Category::create(['name' => 'Sports', 'slug' => 'sports']);
    $other = Category::create(['name' => 'Local', 'slug' => 'local']);
    $tag = Tag::create(['name' => 'League', 'slug' => 'league']);
    $author = User::factory()->create();
    $stories = collect(range(1, 13))->map(function ($i) use ($category, $author) {
        $story = $author->articles()->create([
            'title' => "Story $i",
            'slug' => "story-$i",
            'status' => 'published',
            'published_at' => now()->subDays($i),
            'content' => 'Full text',
        ]);
        $story->categories()->attach($category);

        return $story;
    });
    $stories->last()->tags()->attach($tag);
    $stories->last()->categories()->attach($other);

    DB::table('articles')->where('id', $stories->last()->id)->update(['views' => 100]);

    $url = route('public.category.show', 'sports');
    DB::enableQueryLog();
    $response = $this->get($url)->assertOk();
    $cold = count(DB::getQueryLog());
    DB::flushQueryLog();
    $filtered = $this->get($url.'?tag=league&sort=popular')->assertOk();
    $warm = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($warm)->toBeLessThan($cold);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('public/Category')
        ->has('articles.data', 12)
        ->where('articles.total', 13)
        ->where('articles.data.0.slug', 'story-1')
        ->missing('articles.data.0.content')
        ->where('trending.0.slug', 'story-13')
        ->where('otherCategories.0.articles_count', 1)
        ->where('tags.0.slug', 'league'));
    $filtered->assertInertia(fn (Assert $page) => $page
        ->where('articles.total', 1)
        ->where('articles.data.0.slug', 'story-13')
        ->where('filters.tag', 'league'));

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get($url.'?page=2', [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $response->viewData('page')['version'],
        'X-Inertia-Partial-Component' => 'public/Category',
        'X-Inertia-Partial-Data' => 'articles,filters',
    ])->assertOk()->assertJsonPath('props.articles.data.0.slug', 'story-13')
        ->assertJsonMissingPath('props.trending')
        ->assertJsonMissingPath('props.navCategories');
    $partial = count(DB::getQueryLog());
    DB::disableQueryLog();
    expect($partial)->toBeLessThan($warm);

    $stories->last()->update(['status' => 'draft']);
    $this->get($url.'?sort=oldest')->assertInertia(fn (Assert $page) => $page
        ->where('articles.total', 12)
        ->where('articles.data.0.slug', 'story-12')
        ->where('trending.0.slug', 'story-1'));

    $this->travel(61)->seconds();
    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->has('tags', 0)
        ->where('otherCategories.0.articles_count', 0));
});
