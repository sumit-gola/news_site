<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('keeps content and category assignments when deleting a user', function (string $role) {
    $user = User::factory()->create();
    $admin = User::factory()->create();
    $admin->roles()->attach(App\Models\Role::firstOrCreate(['name' => $role], ['display_name' => 'Super Admin']));
    $ad = DB::table('advertisements')->insertGetId([
        'created_by' => $user->id, 'title' => 'Ad', 'redirect_url' => '/', 'placement_type' => 'header',
    ]);
    $category = DB::table('categories')->insertGetId(['name' => 'Local', 'slug' => 'local']);
    $content = ['user_id' => $user->id, 'title' => 'News', 'slug' => 'news', 'content' => 'Story'];
    $article = DB::table('articles')->insertGetId($content);
    $link = ['article_id' => $article, 'category_id' => $category];
    DB::table('article_category')->insert($link);
    $page = DB::table('pages')->insertGetId($content + ['category_id' => $category]);
    $media = DB::table('media')->insertGetId([
        'user_id' => $user->id, 'file_name' => 'news.jpg', 'file_path' => 'news.jpg', 'file_type' => 'image',
    ]);

    $user->delete();

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
    $this->assertDatabaseHas('articles', ['id' => $article, 'user_id' => $admin->id, 'content' => 'Story']);
    $this->assertDatabaseHas('categories', ['id' => $category]);
    $this->assertDatabaseHas('article_category', $link);
    $this->assertDatabaseHas('pages', ['id' => $page, 'user_id' => $admin->id, 'category_id' => $category]);
    $this->assertDatabaseHas('media', ['id' => $media, 'user_id' => $admin->id, 'file_path' => 'news.jpg']);
    $this->assertDatabaseHas('advertisements', ['id' => $ad, 'created_by' => $admin->id]);
})->with(['super_admin', 'superadmin']);

it('keeps the account and its content without an eligible successor', function () {
    $user = User::factory()->create();
    $user->roles()->attach(App\Models\Role::firstOrCreate(['name' => 'super_admin'], ['display_name' => 'Super Admin']));
    DB::table('articles')->insert(['user_id' => $user->id, 'title' => 'News', 'slug' => 'news', 'content' => 'Story']);

    expect(fn () => $user->delete())->toThrow(Illuminate\Validation\ValidationException::class);
    $this->assertDatabaseHas('users', ['id' => $user->id]);
    $this->assertDatabaseHas('articles', ['user_id' => $user->id]);
});
