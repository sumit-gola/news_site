<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoNewsSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local'), 403);
        $images = collect(glob(public_path('storage/articles/*.png')))
            ->filter(fn ($file) => getimagesize($file))
            ->map(fn ($file) => 'articles/'.basename($file))->values();
        throw_if($images->isEmpty(), 'No local article images found.');

        $towns = ['नीलपुर', 'सूर्यवन', 'गुलाबनगर', 'चंदनगढ़', 'बादलपुर', 'किरणगंज', 'सतरंगपुर', 'अमरवन', 'सोनाघाट', 'दीपनगर'];
        $topics = [
            'khal' => ['स्कूलों के बीच क्रिकेट मुकाबला', 'मैदान में कबड्डी प्रतियोगिता', 'जूनियर हॉकी शिविर', 'शतरंज की खुली स्पर्धा', 'साइकिल रैली'],
            'takanalja' => ['रोबोट बनाने की कार्यशाला', 'छात्रों की विज्ञान प्रदर्शनी', 'डिजिटल पुस्तकालय का उद्घाटन', 'स्थानीय भाषा में कोडिंग शिविर', 'सौर ऊर्जा मॉडल की प्रदर्शनी'],
            'sahatayalkha' => ['युवा कवियों का सम्मेलन', 'बच्चों की कहानी सभा', 'पुरानी किताबों का मेला', 'लोककथा लेखन कार्यशाला', 'पाठक क्लब की पहली बैठक'],
            'manarajana' => ['लोकनृत्य उत्सव', 'खुले मंच पर नाटक', 'लघु फिल्म महोत्सव', 'कठपुतली का खेल', 'लोकगीत संध्या'],
            'rajaya' => ['पौधारोपण अभियान', 'झील किनारे सफाई अभियान', 'हस्तशिल्प मेला', 'छत पर बागवानी की कार्यशाला', 'जल संरक्षण प्रदर्शनी'],
        ];
        $categories = DB::table('categories')->whereNull('deleted_at')->pluck('id', 'slug');
        $batch = Str::lower(Str::random(10));

        DB::transaction(function () use ($towns, $topics, $categories, $images, $batch) {
            foreach ($towns as $i => $town) {
                $number = $i + 1;
                $user = User::create([
                    'name' => 'Demo '.fake('en_IN')->name(),
                    'email' => "demo-news-{$batch}-{$number}@example.invalid",
                    'password' => Str::random(48),
                ]);
                $j = 0;
                foreach ($topics as $slug => $events) {
                    foreach ($events as $event) {
                        $index = 10 * $j + $i;
                        $image = $images[($j + $i) % $images->count()];
                        $count = fake()->numberBetween(25, 180);
                        $venue = fake()->randomElement(['नगर परिसर', 'सामुदायिक केंद्र', 'युवा केंद्र', 'विद्यालय परिसर']);
                        $intro = "{$town} के {$venue} में आयोजित कार्यक्रम में {$count} लोगों ने भाग लिया।";
                        $article = Article::create([
                            'user_id' => $user->id,
                            'slug' => "demo-news-{$batch}-{$number}-{$j}",
                            'title' => "[डेमो] {$town} में {$event}",
                            'excerpt' => $intro,
                            'content' => "<p>{$intro} आयोजन का विषय था ‘{$event}’।</p><p>स्थानीय स्वयंसेवकों ने प्रतिभागियों का स्वागत किया और कार्यक्रम की रूपरेखा बताई। समापन पर लोगों ने अगले आयोजन के लिए सुझाव दिए।</p><p>यह एक काल्पनिक डेमो समाचार है।</p>",
                            'featured_image' => $image,
                            'thumbnail' => $image,
                            'status' => 'published',
                            'published_at' => now()->subHours($index + 1),
                        ]);
                        $article->categories()->attach($categories[$slug]);
                        $j++;
                    }
                }
            }
        });
        $this->command?->info("Created demo batch {$batch}");
    }
}
