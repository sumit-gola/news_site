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

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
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

    public function test_visual_article_image_dimensions_survive_preview_save_and_reopen(): void
    {
        $content = '<p>पहले का पाठ</p><figure class="image image_resized" style="width:320px">'
            .'<img src="/storage/photo.png" alt="News photo" style="aspect-ratio:320 / 180;position:fixed" onerror="bad()">'
            .'</figure><p>Text after the image.</p>';

        $this->actingAs($this->admin)->postJson(route('articles.preview'), [
            'content' => $content,
            'content_format' => 'html',
        ])->assertOk()->assertJsonPath('html', fn (string $html) =>
            str_contains($html, 'aspect-ratio:320 / 180') && ! str_contains($html, 'onerror')
        );

        $this->post('/articles', ['title' => 'Resized visual image', 'content' => $content])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $article = Article::where('title', 'Resized visual image')->firstOrFail();
        $this->assertStringContainsString('width:320px', $article->content);
        $this->assertStringContainsString('alt="News photo"', $article->content);
        $this->assertStringContainsString('पहले का पाठ', $article->content);
        $this->assertStringContainsString('Text after the image.', $article->content);
        $this->assertStringNotContainsString('position:fixed', $article->content);

        $resized = str_replace(['320px', '320 / 180'], ['240px', '240 / 200'], $article->content);
        $this->put("/articles/{$article->id}", ['title' => $article->title, 'content' => $resized])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $article->refresh();
        $this->get(route('articles.edit', $article))->assertOk()
            ->assertInertia(fn ($page) => $page->where('article.content', $article->content));

        $this->post(route('admin.articles.publish', $article))->assertRedirect();
        $this->get(route('news.show', $article->slug))->assertOk()->assertInertia(fn ($page) => $page
            ->where('article.content', fn (string $html) => str_contains($html, 'width:240px')
                && str_contains($html, 'aspect-ratio:240 / 200')));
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

    public function test_authors_only_see_their_own_articles_and_counts(): void
    {
        $author = User::factory()->create();
        $author->assignRole('author');
        $own = $this->createArticle(['user_id' => $author->id]);
        $other = $this->createArticle();
        $this->actingAs($author)->get('/dashboard')->assertRedirect('/admin/articles');
        foreach (['/articles', '/admin/articles'] as $path) {
            $this->get($path)->assertOk()->assertInertia(fn ($page) => $page
                ->where('summary.total', 1)->where('articles.total', 1)
                ->where('articles.data.0.id', $own->id)->has('authors', 1)
                ->where('authors.0.id', $author->id));
            $this->get($path.'?author_id='.$other->user_id)
                ->assertInertia(fn ($page) => $page->where('articles.total', 0));
        }
        $this->get("/articles/{$own->id}")->assertOk();
        $this->get("/articles/{$own->id}/edit")->assertOk();
        $this->post("/admin/articles/{$own->id}/publish")->assertForbidden();
        $this->delete("/articles/{$own->id}")->assertRedirect();
        $this->assertSoftDeleted($own);
    }

    public function test_even_broad_permissions_cannot_cross_author_boundaries(): void
    {
        $user = User::factory()->create();
        $user->permissions()->sync(\App\Models\Permission::where('group', 'articles')->pluck('id'));
        $own = $this->createArticle(['user_id' => $user->id]);
        $other = $this->createArticle();
        $this->actingAs($user);
        $url = "/articles/{$other->id}";
        $this->get($url)->assertForbidden();
        $this->get("$url/edit")->assertForbidden();
        $this->post("$url/preview")->assertForbidden();
        $this->put($url, [])->assertForbidden();
        $this->delete($url)->assertForbidden();
        foreach (['submit', 'approve', 'reject'] as $action) {
            $this->post("$url/$action")->assertForbidden();
        }
        $this->post("/admin$url/publish")->assertForbidden();
        foreach (['delete', 'publish', 'approve', 'reject', 'pending', 'draft'] as $action) {
            $this->patch('/admin/articles/bulk-action', [
                'action' => $action, 'ids' => [$own->id, $other->id],
            ])->assertForbidden();
        }
        $this->assertDatabaseCount('articles', 2);
        expect($own->fresh()->status)->toBe('draft');
        $this->post("/admin/articles/{$own->id}/publish")->assertRedirect();
        expect($own->fresh()->status)->toBe('published');
    }

    public function test_author_creation_ignores_supplied_ownership_and_allows_review(): void
    {
        $author = User::factory()->create();
        $author->assignRole('author');
        $category = Category::create(['name' => 'News', 'slug' => 'news']);
        $this->actingAs($author)->post('/articles', [
            'title' => 'Author draft', 'content' => 'Original article body for review.',
            'user_id' => $this->admin->id, 'category_ids' => [$category->id],
        ])->assertSessionHasNoErrors();
        $article = Article::firstOrFail();
        expect($article->user_id)->toBe($author->id);
        $this->post("/articles/{$article->id}/submit")->assertRedirect();
        expect($article->fresh()->status)->toBe('pending');
        $this->delete("/articles/{$article->id}")->assertForbidden();
        $this->post("/articles/{$article->id}/approve")->assertForbidden();
    }

    public function test_admin_and_super_admin_can_manage_other_authors(): void
    {
        $other = $this->createArticle(['user_id' => User::factory()->create()->id]);
        foreach (Role::ADMIN_NAMES as $name) {
            $role = Role::firstOrCreate(['name' => $name], ['display_name' => $name]);
            $role->syncPermissionsByName(['articles.view', 'articles.edit', 'articles.delete', 'articles.publish', 'articles.approve']);
            $user = User::factory()->create();
            $user->assignRole($name);
            $this->actingAs($user)->get('/admin/articles')->assertInertia(fn ($page) => $page
                ->where('articles.data.0.id', $other->id));
            foreach (['view', 'update', 'delete', 'publish', 'approve', 'reject'] as $ability) {
                expect($user->can($ability, $other))->toBeTrue();
            }
        }
    }

    public function test_admin_can_reassign_an_article_only_to_an_active_user(): void
    {
        $article = $this->createArticle();
        $user = User::factory()->create();
        $url = "/articles/{$article->id}";
        $fields = $article->only('title', 'content');
        $this->actingAs($this->admin)->put($url, $fields + ['author_id' => $user->id])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($user->id, $article->fresh()->user_id);

        $inactive = User::factory()->create(['status' => 'inactive']);
        $this->put($url, $fields + ['author_id' => $inactive->id])->assertSessionHasErrors('author_id');
        $this->put($url, $fields)->assertSessionHasNoErrors();
        $this->assertSame($user->id, $article->fresh()->user_id);
    }

    public function test_author_can_edit_own_draft_but_cannot_transfer_it(): void
    {
        $user = User::factory()->create();
        $user->assignRole('author');
        $article = $this->createArticle(['user_id' => $user->id]);
        $url = "/articles/{$article->id}";
        $fields = $article->only('title', 'content');
        $this->actingAs($user)->put($url, $fields)->assertRedirect()->assertSessionHasNoErrors();
        $this->put($url, $fields + ['author_id' => $this->admin->id])->assertForbidden();
        $this->assertSame($user->id, $article->fresh()->user_id);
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
