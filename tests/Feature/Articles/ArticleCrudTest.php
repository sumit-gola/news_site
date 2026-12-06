<?php

namespace Tests\Feature\Articles;

use App\Models\Article;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArticleCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->admin    = User::where('email', 'admin@newsportal.com')->first();
    }

    // ─── Create ───────────────────────────────────────────────────────────────

    public function test_admin_can_create_article(): void
    {
        $category = Category::create(['name' => 'News', 'slug' => 'news']);

        $response = $this->actingAs($this->admin)->post('/articles', [
            'title'       => 'Test Article Title',
            'excerpt'     => 'A short excerpt for the article.',
            'content'     => '<p>The full article content goes here.</p>',
            'category_ids'=> [$category->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('articles', ['title' => 'Test Article Title', 'status' => 'draft']);
    }

    public function test_article_editor_saves_formatted_body_in_articles_content(): void
    {
        $this->actingAs($this->admin)->post('/articles', [
            'title' => 'Article editor draft',
            'content' => "## Story heading\n\nA **formatted** paragraph.\n\n![News photo](https://example.com/photo.jpg)",
            'content_format' => 'markdown',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $article = Article::where('title', 'Article editor draft')->firstOrFail();
        $this->assertSame('draft', $article->status);
        $this->assertSame('Story heading A formatted paragraph.', $article->excerpt);
        $this->assertSame($article->excerpt, $article->meta->meta_description);
        $this->assertStringContainsString('<h2>Story heading</h2>', $article->content);
        $this->assertStringContainsString('<strong>formatted</strong>', $article->content);
        $this->assertStringContainsString('src="https://example.com/photo.jpg"', $article->content);
        $this->assertStringContainsString('alt="News photo"', $article->content);

        $this->actingAs($this->admin)->postJson("/articles/{$article->id}/preview", [
            'content' => $article->content . '<p>Unsaved preview text.</p><script>alert(1)</script>',
        ])->assertOk()->assertJsonPath('html', fn (string $html) =>
            str_contains($html, '<strong>formatted</strong>')
            && str_contains($html, '<p>Unsaved preview text.</p>')
            && !str_contains($html, '<script>')
        );
        $this->assertStringNotContainsString('Unsaved preview text.', $article->fresh()->content);

        $disk = Storage::fake('public');
        $this->actingAs($this->admin)->post("/articles/{$article->id}", [
            '_method' => 'PUT',
            'title' => $article->title,
            'content' => $article->content . <<<'HTML'
                <p>Additional text from the edit page.</p>
                <figure class="table" style="width:80%">
                    <table><colgroup><col style="width:40%"><col style="width:60%"></colgroup>
                        <thead><tr><th colspan="2">Results</th></tr></thead>
                        <tbody><tr><td style="background-color:#dddddd;text-align:right;position:fixed">1</td><td>2</td></tr></tbody>
                    </table>
                    <figcaption>Table caption</figcaption>
                </figure>
                HTML,
            'thumbnail' => UploadedFile::fake()->create('thumbnail.png', 4, 'image/png'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $article->refresh();
        $this->assertNotEmpty($article->thumbnail);
        $disk->assertExists($article->thumbnail);
        $this->assertStringContainsString('<strong>formatted</strong>', $article->content);
        $this->assertStringContainsString('src="https://example.com/photo.jpg"', $article->content);
        $this->assertStringContainsString('<p>Additional text from the edit page.</p>', $article->content);
        $this->assertStringContainsString('width:40%', $article->content);
        $this->assertStringContainsString('colspan="2"', $article->content);
        $this->assertStringContainsString('text-align:right', $article->content);
        $this->assertStringContainsString('background-color:#dddddd', $article->content);
        $this->assertStringContainsString('<figcaption>Table caption</figcaption>', $article->content);
        $this->assertStringNotContainsString('position:fixed', $article->content);
    }

    public function test_guest_cannot_create_article(): void
    {
        $this->post('/articles', ['title' => 'Test'])->assertRedirect('/login');
    }

    // ─── Update ───────────────────────────────────────────────────────────────

    public function test_admin_can_edit_own_draft(): void
    {
        $article = $this->createArticle(['user_id' => $this->admin->id]);

        $response = $this->actingAs($this->admin)->put("/articles/{$article->id}", [
            'title'   => 'Updated Title',
            'excerpt' => 'Updated excerpt.',
            'content' => '<p>Updated content.</p>',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('articles', ['id' => $article->id, 'title' => 'Updated Title']);
    }

    public function test_retired_roles_cannot_manage_editorial_content(): void
    {
        foreach (Role::RETIRED_NAMES as $roleName) {
            $user = User::factory()->create();
            $user->roles()->attach(Role::create(['name' => $roleName, 'display_name' => ucfirst($roleName)]));
            $article = $this->createArticle(['user_id' => $user->id]);

            $this->actingAs($user)->get('/articles')->assertForbidden();
            $this->post('/articles')->assertForbidden();
            $this->put("/articles/{$article->id}", [])->assertForbidden();
            $this->delete("/articles/{$article->id}")->assertForbidden();
            $this->post("/articles/{$article->id}/submit")->assertForbidden();
            $this->post("/admin/articles/{$article->id}/publish")->assertForbidden();
            $this->get('/categories')->assertForbidden();
            $this->get('/pages')->assertForbidden();
            $this->get('/api/media')->assertForbidden();
            $this->post('/editor/images/upload')->assertForbidden();
            $this->assertDatabaseHas('articles', ['id' => $article->id, 'user_id' => $user->id, 'status' => 'draft']);
        }
    }

    // ─── Delete ───────────────────────────────────────────────────────────────

    public function test_admin_can_delete_any_article(): void
    {
        $article = $this->createArticle();

        $this->actingAs($this->admin)
            ->delete("/articles/{$article->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('articles', ['id' => $article->id]);
    }

    // ─── Workflow ─────────────────────────────────────────────────────────────

    public function test_admin_can_submit_draft_for_approval(): void
    {
        $category = Category::create(['name' => 'News', 'slug' => 'news']);
        $article  = $this->createArticle(['user_id' => $this->admin->id]);
        $article->categories()->attach($category->id);

        $this->actingAs($this->admin)
            ->post("/articles/{$article->id}/submit")
            ->assertRedirect();

        $this->assertDatabaseHas('articles', ['id' => $article->id, 'status' => 'pending']);
    }

    public function test_admin_can_publish_article(): void
    {
        $article = $this->createArticle(['status' => 'pending']);

        $this->actingAs($this->admin)
            ->post("/admin/articles/{$article->id}/publish")
            ->assertRedirect();

        $this->assertDatabaseHas('articles', ['id' => $article->id, 'status' => 'published']);
    }

    private function createArticle(array $attributes = []): Article
    {
        return Article::create(array_replace([
            'user_id' => $this->admin->id,
            'title' => 'Test article',
            'slug' => (string) Str::uuid(),
            'content' => '<p>Test article body.</p>',
            'status' => 'draft',
        ], $attributes));
    }
}
