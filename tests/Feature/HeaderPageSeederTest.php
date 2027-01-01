<?php

use App\Models\Page;
use App\Models\User;
use Database\Seeders\HeaderPageSeeder;

test('header seeding waits for an author and preserves edits and deletions on reruns', function () {
    $this->seed(HeaderPageSeeder::class);
    expect(Page::count())->toBe(0);

    User::factory()->create();
    $this->seed(HeaderPageSeeder::class);
    expect(Page::published()->inMenu()->orderBy('order')->pluck('slug')->all())->toBe([
        'contact-us', 'our-team', 'send-a-tip', 'advertise', 'corrections',
    ]);

    Page::where('slug', 'our-team')->update(['title' => 'Editors', 'show_in_menu' => false]);
    Page::where('slug', 'advertise')->delete();
    $this->seed(HeaderPageSeeder::class);

    expect(Page::withTrashed()->count())->toBe(5)
        ->and(Page::inMenu()->count())->toBe(3)
        ->and(Page::where('slug', 'our-team')->value('title'))->toBe('Editors')
        ->and(Page::where('slug', 'advertise')->exists())->toBeFalse();
});
