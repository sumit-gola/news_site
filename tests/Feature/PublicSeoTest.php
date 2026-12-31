<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use App\Services\NewsImages;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    $this->author = User::factory()->create(['name' => 'News Writer']);
    $this->story = $this->author->articles()->create([
        'title' => 'खबर & बाजार', 'slug' => 'markets', 'status' => 'published',
        'published_at' => now()->subHour(), 'content' => '<p>आज की खबर</p>',
    ]);
});

test('initial article metadata is unique, safe and independent of share parameters', function () {
    $this->story->meta()->create(['language' => 'hi', 'meta_description' => 'Test </script><script>alert(1)</script>']);
    $original = $this->story->updated_at;
    $this->travel(3)->minutes();
    $html = $this->get('/news/markets?preview=1&utm_source=example')->assertOk()->getContent();
    expect(substr_count($html, 'rel="canonical"'))->toBe(1)
        ->and($html)->toContain('lang="hi"', 'rel="canonical" href="'.url('/news/markets').'"')
        ->not->toContain('</script><script>alert(1)</script>');
    preg_match('/<script id="news-schema" type="application\/ld\+json">(.*?)<\/script>/s', $html, $match);
    $schema = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
    $news = $schema['@graph'][2];
    expect($news['@type'])->toBe('NewsArticle')
        ->and($news['wordCount'])->toBe(3)
        ->and($news['author']['name'])->toBe('News Writer')
        ->and($this->story->fresh()->updated_at->equalTo($original))->toBeTrue();
});

test('sitemaps include public canonical URLs and honor the rolling news window', function () {
    $category = Category::create(['name' => 'Business', 'slug' => 'business']);
    $this->story->categories()->attach($category);
    foreach (['draft', 'future', 'old', 'hidden', 'alternate'] as $slug) {
        $article = $this->author->articles()->create([
            'slug' => $slug, 'title' => $slug, 'content' => 'Test',
            'status' => $slug === 'draft' ? 'draft' : 'published',
            'published_at' => match ($slug) {
                'old' => now()->subDays(3),
                'future' => now()->addDay(),
                default => now(),
            },
        ]);
        if ($slug === 'hidden') {
            $article->meta()->create(['noindex' => true]);
        }
        if ($slug === 'alternate') {
            $article->meta()->create(['canonical_url' => 'https://example.org/stories/alternate']);
        }
    }
    $index = $this->get('/sitemap.xml')->assertOk()->getContent();
    $xml = simplexml_load_string($index);
    expect($xml->sitemap)->toHaveCount(5);
    foreach ($xml->sitemap as $map) {
        $body = $this->get((string) $map->loc)->assertOk()->getContent();
        expect(simplexml_load_string($body))->toBeInstanceOf(SimpleXMLElement::class);
    }
    $this->get('/sitemap-articles.xml')->assertSee('/news/old')->assertSee('/news/markets')
        ->assertDontSee('/news/draft')->assertDontSee('/news/future')->assertDontSee('/news/hidden')->assertDontSee('/news/alternate');
    $this->get('/news-sitemap.xml')->assertSee('खबर &amp; बाजार', false)->assertDontSee('/news/old');
    $this->get('/news/future')->assertNotFound();
    $this->get('/news/hidden')->assertSee('noindex,follow');
    $this->get('/search?q=test')->assertSee('noindex,follow');
    $this->get('/login')->assertSee('noindex,nofollow');
    $this->get('/sitemap-categories.xml')->assertSee('/category/business');
    foreach (range(1, 2) as $visit) {
        $this->get('/author/news-writer-'.$this->author->id)->assertOk()->assertSee('ProfilePage');
        $this->get('/category/business')->assertOk()->assertSee('CollectionPage');
    }
    $this->get('/sitemap-authors.xml')->assertSee('/author/news-writer-');
    $this->get('/')->assertSee('markets');
    $this->story->update(['status' => 'draft']);
    $this->get('/sitemap-articles.xml')->assertDontSee('/news/markets');
    $this->get('/')->assertDontSee('markets');
});

test('navigation and card caches reduce queries without caching user data', function () {
    DB::enableQueryLog();
    $this->get('/')->assertOk();
    $cold = count(DB::getQueryLog());
    DB::flushQueryLog();
    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->where('auth.user', null));
    $warm = count(DB::getQueryLog());
    expect($warm)->toBeLessThan($cold);
    $this->actingAs($this->author)->get('/')->assertInertia(fn ($page) => $page->where('auth.user.id', $this->author->id));
    DB::disableQueryLog();
});

test('image generation preserves originals, supports reruns and avoids upscaling', function () {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('WebP encoding requires GD.');
    }
    $disk = Storage::fake('public');
    $file = UploadedFile::fake()->image('story.jpg', 420, 280);
    $path = $file->store('articles', 'public');
    $original = $disk->get($path);
    $this->story->update(['featured_image' => $path]);
    $this->artisan('news:images')->assertSuccessful();
    $images = app(NewsImages::class);
    $info = $images->info($path);
    expect($info['formats']['webp'])->toBe([320, 420])
        ->and($images->generate($path))->toBeFalse()
        ->and($disk->get($path))->toBe($original)
        ->and($images->info('https://example.org/remote.jpg'))->toBeNull();
    $this->get('/news/markets')->assertSee('property="og:image:width" content="420"', false);
});

test('tag archives, CMS pages and paginated lists keep distinct metadata', function () {
    $tag = Tag::create(['name' => 'Markets', 'slug' => 'markets']);
    $this->story->tags()->attach($tag);
    $this->get('/tag/markets')->assertOk()->assertSee('Markets News and Updates');
    $this->get('/sitemap-tags.xml')->assertSee('/tag/markets');
    Page::create(['title' => 'Desk policy', 'slug' => 'desk-policy', 'status' => 'published',
        'published_at' => now(), 'content' => '<p>Policy text</p>', 'user_id' => $this->author->id, 'noindex' => true]);
    $this->get('/page/desk-policy')->assertOk()->assertSee('noindex,follow');
    $this->get('/sitemap-pages.xml')->assertDontSee('desk-policy');
    $this->get('/news?page=2&utm_source=test')->assertOk()->assertSee('rel="canonical" href="'.url('news').'?page=2"', false);
});

test('headline hints require editorial permission and ignore the post being edited', function () {
    $path = '/articles/check-headline';
    $data = ['title' => $this->story->title];
    $this->actingAs($this->author)->postJson($path, $data)->assertForbidden();
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->postJson($path, $data)->assertJson(['duplicate' => true]);
    $this->postJson($path, $data + ['id' => $this->story->id])->assertJson(['duplicate' => false]);
});
