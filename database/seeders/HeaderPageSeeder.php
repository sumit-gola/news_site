<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HeaderPageSeeder extends Seeder
{
    private const PAGES = [
        'contact-us' => ['Contact Us', 'Have a question about a story? Include its headline, the publication date and a link so the newsroom can find it quickly.'],
        'our-team' => ['Our Team', 'Reporters gather the facts, editors review each story, and photographers bring readers closer to events on the ground.'],
        'send-a-tip' => ['Send a Tip', 'Tell us what happened, where it happened and when. Include public sources that can help our reporters verify the details.'],
        'advertise' => ['Advertise', 'Planning a campaign? Start with your preferred dates, the audience you want to reach and the sections where you would like your ad to appear.'],
        'corrections' => ['Corrections', 'Spotted an error? Tell us which sentence needs review and share a source for the correction. Include the article link so we can check the original wording.'],
    ];

    public function run(): void
    {
        $author = User::whereHas('roles', fn ($roles) => $roles->whereIn('name', Role::ADMIN_NAMES))
            ->orderBy('id')->first() ?? User::orderBy('id')->first();

        if (! $author) {
            $this->command?->warn('Create a user before seeding header pages.');

            return;
        }

        DB::transaction(function () use ($author) {
            $order = 0;
            foreach (self::PAGES as $slug => [$title, $text]) {
                // Preserve editorial changes and never restore intentionally deleted pages.
                Page::withTrashed()->firstOrCreate(['slug' => $slug], [
                    'title' => $title,
                    'content' => '<p>'.$text.'</p>',
                    'user_id' => $author->id,
                    'template' => 'full-width',
                    'status' => 'published',
                    'published_at' => now(),
                    'show_in_menu' => true,
                    'order' => ++$order,
                    'noindex' => true,
                ]);
            }
        });
    }
}
