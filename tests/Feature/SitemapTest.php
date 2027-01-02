<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private function article(string $slug, array $data = []): Article
    {
        return Article::create($data + [
            'slug' => $slug, 'title' => 'A & B <news> हिंदी', 'content' => 'Story',
            'user_id' => User::factory()->create()->id,
            'status' => 'published', 'published_at' => now(),
        ]);
    }

    private function xml(string $feed = 'sitemap-articles'): string
    {
        $response = $this->get("/$feed.xml")->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = $feed === 'sitemap' ? $response->getContent() : $response->streamedContent();
        $this->assertNotFalse(simplexml_load_string($xml));

        return $xml;
    }

    public function test_public_urls_metadata_and_visibility(): void
    {
        config(['app.url' => 'https://example.org', 'sitemap.publication' => 'A & B', 'sitemap.language' => 'hi']);
        $this->get('/robots.txt')->assertSeeText('Sitemap: https://example.org/sitemap.xml');
        $article = $this->article('story');
        $this->article('pending', ['status' => 'pending']);
        $this->article('undated', ['published_at' => null]);
        $this->article('reprint')->meta()->create(['canonical_url' => 'https://other.example/story']);
        $xml = $this->xml();
        $this->assertSame(2, substr_count($xml, '<url>'));
        $this->assertStringContainsString('/news/reprint</loc>', $xml);
        $this->assertStringContainsString('<loc>https://example.org/news/story</loc><lastmod>'.$article->updated_at->toAtomString(), $xml);
        $news = $this->xml('news-sitemap');
        $this->assertStringNotContainsString('/news/reprint', $news);
        $this->assertStringContainsString('<news:name>A &amp; B</news:name><news:language>hi', $news);
        $this->assertStringContainsString('<news:title>A &amp; B &lt;news&gt; हिंदी', $news);
        $this->assertStringContainsString('<news:publication_date>'.$article->published_at->toAtomString(), $news);
    }

    public function test_archive_includes_all_5670_published_routes_across_chunks(): void
    {
        $author = User::factory()->create();
        foreach (array_chunk(range(1, 5670), 100) as $ids) {
            Article::insert(array_map(fn ($id) => [
                'user_id' => $author->id, 'title' => 'Story', 'content' => 'Body',
                'slug' => "story-$id", 'status' => 'published', 'published_at' => now()->subDays(5),
            ], $ids));
        }

        $this->artisan('sitemap:generate')->assertSuccessful();
        $xml = $this->xml();
        preg_match_all('~<loc>(.*?)</loc>~', $xml, $matches);
        $this->assertCount(5670, array_unique($matches[1]));
        $this->assertSame(5670, substr_count($xml, '<url>'));
    }

    public function test_cached_pages_change_only_after_commit(): void
    {
        $this->freezeSecond();
        $empty = $this->xml();
        $article = $this->article('first', ['status' => 'draft']);
        $this->assertSame($empty, $this->xml());
        DB::beginTransaction();
        $article->update(['status' => 'published']);
        $this->assertSame($empty, $this->xml());
        DB::rollBack();
        $this->assertSame($empty, $this->xml());
        DB::transaction(fn () => $article->refresh()->update(['status' => 'published']));
        $this->assertStringContainsString('/news/first', $this->xml());
        $this->travel(1)->minute();
        $article->update(['slug' => 'new', 'title' => 'Changed']);
        $this->assertStringContainsString('/news/new</loc><lastmod>'.now()->toAtomString(), $this->xml());
        $this->assertStringNotContainsString('/news/first', $this->xml());
        $article->delete();
        $this->assertSame($empty, $this->xml());
        $article->restore();
        $this->assertStringContainsString('Changed', $this->xml('news-sitemap'));
        $article->update(['status' => 'draft']);
        $this->assertSame($empty, $this->xml());
        $this->article('added');
        $this->assertStringContainsString('/news/added', $this->xml());
    }

    public function test_time_boundaries_without_writes(): void
    {
        $this->freezeSecond();
        $this->article('scheduled', ['published_at' => now()->addSeconds(15)]);
        $this->article('old', ['published_at' => now()->subHours(48)->addSeconds(10)]);
        $this->assertStringNotContainsString('scheduled', $this->xml());
        $this->assertStringContainsString('/news/old', $this->xml('news-sitemap'));
        $this->travel(10)->seconds();
        $this->assertStringNotContainsString('<url>', $this->xml('news-sitemap'));
        $this->travel(5)->seconds();
        $this->assertStringContainsString('/news/scheduled', $this->xml('news-sitemap'));
        $this->assertSame(2, substr_count($this->xml(), '<url>'));
    }

    public function test_admin_publish_preserves_scheduled_date(): void
    {
        $this->freezeSecond();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $article = $this->article('tomorrow', ['status' => 'draft', 'published_at' => now()->addDay()]);
        $this->actingAs($admin)->post(route('admin.articles.publish', $article))->assertRedirect();
        $this->assertTrue($article->refresh()->published_at->equalTo(now()->addDay()));
        $this->get('/news/tomorrow')->assertRedirect(route('home'));
        $this->assertStringNotContainsString('tomorrow', $this->xml());
        $this->travel(1)->day();
        $this->artisan('sitemap:generate --if-needed')->assertSuccessful();
        $this->assertStringContainsString('/news/tomorrow', $this->xml());
    }

    public function test_split_by_count_and_uncompressed_bytes_and_rebuild(): void
    {
        config(['sitemap.article_limit' => 2, 'sitemap.news_limit' => 2]);
        $this->freezeSecond();
        $this->article('one');
        $this->article('two');
        $this->article('three', ['published_at' => now()->subHour()]);
        $this->artisan('sitemap:generate')->assertSuccessful();
        $this->assertSame(4, substr_count($this->xml('sitemap'), '<sitemap>'));
        foreach (['sitemap-articles', 'news-sitemap'] as $feed) {
            $first = $this->xml($feed);
            $this->assertSame(2, substr_count($first, '<url>'));
            $this->assertMatchesRegularExpression('~/news/two</loc>.*?/news/one</loc>~s', $first);
            $this->assertStringContainsString('/news/three', $this->xml($feed.'-2'));
        }
        config(['sitemap.byte_limit' => 265]);
        $this->assertLessThanOrEqual(265, strlen($this->xml()));
        $this->assertStringContainsString('sitemap-articles-3.xml', $this->xml('sitemap'));
        $this->get('/sitemap-articles-4.xml')->assertNotFound();
    }
}
