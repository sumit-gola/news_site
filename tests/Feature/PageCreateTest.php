<?php

use App\Models\Page;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    \Illuminate\Support\Facades\Storage::fake('local');
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->manager = User::factory()->create();
    $this->manager->assignRole('admin');
});

test('page creation requires an authenticated page manager', function () {
    $this->get('/pages/create')->assertRedirect(route('login'));
    $this->post('/pages')->assertRedirect(route('login'));
    $author = User::factory()->create();
    $author->assignRole('author');
    $this->actingAs($author)->get('/pages/create')->assertForbidden();
    $this->post('/pages', ['title' => 'Unauthorized'])->assertForbidden();
    $this->assertDatabaseCount('pages', 0);
});

test('page manager receives the create form with categories', function () {
    $this->actingAs($this->manager)->get('/pages/create')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('pages/Create')->has('categories'));
});

test('invalid page fields return errors without saving', function () {
    $this->actingAs($this->manager)->from('/pages/create')->post('/pages', [
        'title' => ' ', 'slug' => 'Bad slug', 'category_id' => 99999,
        'status' => 'hidden', 'order' => -1, 'canonical_url' => 'invalid',
        'template' => 'other', 'meta_description' => str_repeat('a', 161),
    ])->assertRedirect('/pages/create')->assertSessionHasErrors([
        'title', 'slug', 'category_id', 'status', 'order', 'canonical_url', 'template', 'meta_description',
    ]);
    $this->assertDatabaseCount('pages', 0);
});

test('saving a page defaults to a private draft and rejects duplicate slugs', function () {
    $this->actingAs($this->manager)->post('/pages', ['title' => 'Editorial Policy'])
        ->assertRedirect('/pages')->assertSessionHas('success');
    $this->assertDatabaseHas('pages', [
        'slug' => 'editorial-policy', 'user_id' => $this->manager->id,
        'status' => 'draft', 'published_at' => null,
    ]);
    $this->post('/pages', ['title' => 'Another', 'slug' => 'editorial-policy'])
        ->assertSessionHasErrors('slug');
    $this->assertDatabaseCount('pages', 1);
    $this->get('/page/editorial-policy')->assertNotFound();
});

test('publishing a page saves content and SEO and opens its public URL', function () {
    $this->actingAs($this->manager)->post('/pages', [
        'title' => 'Our Newsroom', 'slug' => 'our-newsroom', 'status' => 'published',
        'template' => 'landing', 'content' => '<p>Meet our team</p>',
        'meta_title' => 'Newsroom', 'og_image' => 'https://example.org/team.jpg',
        'noindex' => true,
    ])->assertRedirect('/pages');
    $page = Page::sole();
    expect($page->published_at)->not->toBeNull()
        ->and($page->content)->toContain('Meet our team')
        ->and($page->noindex)->toBeTrue()
        ->and($page->seo_meta['meta_title'])->toBe('Newsroom')
        ->and($page->seo_meta['og_image'])->toBe('https://example.org/team.jpg');
    $this->put('/pages/our-newsroom', [
        'title' => 'Our Newsroom', 'slug' => 'our-newsroom',
        'meta_title' => 'Updated', 'canonical_url' => 'https://example.org/newsroom',
    ])->assertRedirect('/pages');
    expect($page->refresh()->seo_meta)->toMatchArray([
        'meta_title' => 'Updated', 'og_image' => 'https://example.org/team.jpg',
        'canonical_url' => 'https://example.org/newsroom',
    ]);
    auth()->logout();
    $this->get('/page/our-newsroom')->assertOk();
});

test('a scheduled page stays private until the publication date', function () {
    $this->actingAs($this->manager)->post('/pages', [
        'title' => 'Tomorrow', 'status' => 'published', 'published_at' => now()->addDay()->toDateTimeString(),
    ])->assertRedirect('/pages');
    auth()->logout();
    $this->get('/page/tomorrow')->assertNotFound();
    expect(Page::published()->count())->toBe(0);
    $this->travel(2)->days();
    $this->get('/page/tomorrow')->assertOk();
});

test('a private preview uses the public template without saving', function () {
    $this->post('/pages/preview')->assertRedirect(route('login'));
    $this->actingAs($this->manager)->post('/pages/preview', [
        'title' => 'Unpublished', 'content' => '<p>Preview text</p>', 'template' => 'landing',
    ])->assertOk()->assertInertia(fn (Assert $p) => $p->component('public/PageShow')
        ->where('page.template', 'landing')->where('page.noindex', true)->where('page.views', 0));
    $this->assertDatabaseCount('pages', 0);
});

test('scheduled Hindi pages enter the menu at the requested instant', function () {
    $this->travelTo(now()->startOfDay());
    $slug = "\u{0928}\u{0908}-news";
    $this->actingAs($this->manager)->post('/pages', [
        'title' => 'Hindi news', 'slug' => $slug, 'status' => 'published',
        'published_at' => now()->format('Y-m-d').'T10:30:00+05:30',
        'menu_label' => 'Read', 'is_featured' => true, 'show_in_menu' => true,
    ])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('pages', ['slug' => $slug, 'published_at' => now()->format('Y-m-d').' 05:00:00']);
    $this->get('/about-us')->assertInertia(fn (Assert $p) => $p->has('cmsLinks', 0));
    $this->travel(5)->hours();
    $this->get('/page/'.rawurlencode($slug))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->where('cmsLinks.0.label', 'Read')->where('cmsLinks.0.featured', true));
});

test('parent links reject cycles and revisions stay private', function () {
    $this->actingAs($this->manager)->post('/pages', ['title' => 'Team', 'status' => 'published']);
    $team = Page::sole();
    $this->post('/pages', ['title' => 'Editor', 'status' => 'published', 'parent_id' => $team->id]);
    $this->put('/pages/team', ['title' => 'Team', 'parent_id' => Page::whereSlug('editor')->firstOrFail()->id])
        ->assertSessionHasErrors('parent_id');
    $this->put('/pages/team', ['title' => 'Our team', 'slug' => 'team'])->assertRedirect('/pages');
    $this->get('/pages/team/edit')->assertInertia(fn (Assert $p) => $p->where('revisions.0.title', 'Team'));
    auth()->logout();
    $this->get('/page/editor')->assertInertia(fn (Assert $p) => $p->missing('revisions')->where('ancestors.0.title', 'Our team'));
});

test('sitemap and initial HTML respect indexing and sharing settings', function () {
    $this->actingAs($this->manager)->post('/pages', [
        'title' => 'Contact', 'status' => 'published', 'meta_title' => 'Contact us', 'og_image' => '/team.jpg',
    ]);
    $this->post('/pages', ['title' => 'Hidden', 'status' => 'published', 'noindex' => true]);
    $this->get('/page/contact')->assertSee('property="og:title" content="Contact us"', false)
        ->assertSee('property="og:image" content="'.url('/team.jpg').'"', false);
    $this->get('/page/hidden')->assertSee('name="robots" content="noindex,nofollow"', false);
    $root = storage_path('framework/testing/sitemap-'.uniqid());
    mkdir($root, 0755, true);
    $this->app->usePublicPath($root);
    try {
        $this->artisan('sitemap:generate')->assertSuccessful();
        $xml = file_get_contents($root.'/sitemap.xml');
        expect($xml)->toContain('/page/contact')->not->toContain('/page/hidden');
    } finally {
        \Illuminate\Support\Facades\File::deleteDirectory($root);
    }
});

test('the public header menu follows page visibility, publication dates and order', function () {
    $this->actingAs($this->manager);
    foreach ([
        ['title' => 'About Us', 'order' => 2],
        ['title' => 'Contact Us', 'order' => 1],
        ['title' => 'Hidden', 'show_in_menu' => false],
        ['title' => 'Draft', 'status' => 'draft'],
        ['title' => 'Later', 'published_at' => now()->addDay()->toDateTimeString()],
    ] as $page) {
        $this->post('/pages', $page + ['status' => 'published'])->assertSessionHasNoErrors();
    }

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('navPages', 2)
        ->where('navPages.0.label', 'Contact Us')
        ->where('navPages.1.href', '/page/about-us'));
    Page::where('slug', 'contact-us')->update(['show_in_menu' => false]);
    $this->get('/page/about-us')->assertInertia(fn (Assert $page) => $page
        ->has('navPages', 1)
        ->where('navPages.0.label', 'About Us'));
});
