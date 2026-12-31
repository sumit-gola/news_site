<?php

use App\Models\Article;
use App\Models\User;

test('article previews are present in the initial HTML without JavaScript', function () {
    $this->withoutVite();
    $article = Article::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Stocks & Markets',
        'slug' => 'stocks',
        'content' => '<p>News &amp; updates</p>',
        'featured_image' => '/storage/stocks.jpg',
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->get('/news/stocks')->assertOk()
        ->assertSee('property="og:title" content="Stocks &amp; Markets"', false)
        ->assertSee('property="og:description" content="News &amp; updates"', false)
        ->assertSee('property="og:image" content="'.url('/storage/stocks.jpg').'"', false)
        ->assertSee('property="og:url" content="'.url('/news/stocks').'"', false);

    $article->update(['featured_image' => 'articles/stocks.jpg']);
    $article->meta()->create(['og_image' => 'articles/stocks.jpg']);
    $this->get('/news/stocks')->assertOk()
        ->assertSee('property="og:image" content="'.asset('storage/articles/stocks.jpg').'"', false);

    $firstLink = $this->get('/news/stocks')->viewData('page')['props']['whatsappUrl'];
    expect($firstLink)->toStartWith(url('/news/stocks').'?preview=');
    expect($this->get($firstLink)->viewData('page')['props']['whatsappUrl'])->toBe($firstLink);

    $article->update(['thumbnail' => 'thumbs/stocks.jpg']);
    $response = $this->get('/news/stocks?ref=share')->assertOk()
        ->assertSee('property="og:image" content="'.asset('storage/thumbs/stocks.jpg').'"', false)
        ->assertSee('property="og:url" content="'.url('/news/stocks').'"', false)
        ->assertSee('name="twitter:card" content="summary_large_image"', false);
    expect($response->viewData('page')['props']['whatsappUrl'])->not->toBe($firstLink);

    $article->meta()->update([
        'meta_title' => 'Custom title',
        'meta_description' => 'Custom summary',
        'og_image' => 'https://example.com/custom.jpg',
    ]);
    $this->get('/news/stocks')->assertOk()
        ->assertSee('property="og:title" content="Custom title"', false)
        ->assertSee('property="og:description" content="Custom summary"', false)
        ->assertSee('name="twitter:image" content="https://example.com/custom.jpg"', false);
});
