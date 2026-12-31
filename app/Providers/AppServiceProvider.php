<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Category;
use App\Policies\ArticlePolicy;
use App\Policies\CategoryPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        Article::class       => ArticlePolicy::class,
        Category::class      => CategoryPolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Article::class, Category::class, \App\Models\ArticleMeta::class, \App\Models\Tag::class, \App\Models\Page::class, \App\Models\User::class] as $model) {
            $invalidate = static function ($record) {
                if ($record instanceof \App\Models\User && !$record->wasChanged('name') && $record->exists) {
                    return;
                }
                DB::afterCommit(fn () => \App\Services\PublicCache::invalidate());
            };
            $model::saved($invalidate);
            $model::deleted($invalidate);
        }

        $this->registerPolicies();
        $this->configureDefaults();
    }

    /**
     * Register model policies.
     */
    protected function registerPolicies(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
