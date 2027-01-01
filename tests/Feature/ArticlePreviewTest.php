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

test('the initial share markup identifies the uploaded thumbnail and its actual dimensions', function () {
    $this->withoutVite();
    $disk = \Illuminate\Support\Facades\Storage::fake('public');
    $disk->put('articles/share.png', file_get_contents(public_path('logo5.png')));
    [$width, $height] = getimagesize($disk->path('articles/share.png'));
    $article = Article::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Share preview',
        'slug' => 'share-preview',
        'content' => 'Story',
        'thumbnail' => 'articles/share.png',
        'featured_image' => asset('storage/articles/featured.jpg'),
        'status' => 'published',
        'published_at' => now(),
    ]);
    $article->meta()->create(['og_image' => 'articles/featured.jpg']);
    $image = asset('storage/articles/share.png');

    $this->get('/news/share-preview')->assertOk()
        ->assertSee('property="og:image" content="'.$image.'"', false)
        ->assertSee('property="og:image:width" content="'.$width.'"', false)
        ->assertSee('property="og:image:height" content="'.$height.'"', false)
        ->assertSee('property="og:image:type" content="image/png"', false)
        ->assertSee('rel="image_src" href="'.$image.'"', false)
        ->assertDontSee('<img src="/logo5.webp"', false);
});

test('unavailable public article links redirect home without recording views', function () {
    $this->get('/news/missing-story?preview=old')->assertRedirectToRoute('home');

    $article = Article::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Unavailable story',
        'slug' => 'unavailable-story',
        'content' => 'Private draft',
        'status' => 'draft',
    ]);
    $url = route('news.show', $article->slug);
    $this->get($url)->assertRedirectToRoute('home');
    expect($article->fresh()->views)->toBe(0);

    $article->delete();
    $this->get($url)->assertRedirectToRoute('home');
    $this->get('/category/nonexistent')->assertNotFound();
});
