<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class PublicCache
{
    public static function invalidate(): void
    {
        Cache::forever('public:revision', Str::uuid()->toString());
        Cache::forget('nav_categories_tree_v2');
    }

    // Only cache public data, never session-bearing HTML or Inertia responses.
    public static function remember(string $key, int $seconds, Closure $load): mixed
    {
        $revision = Cache::get('public:revision', 'initial');
        $host = sha1(url('/'));

        return Cache::remember("public:$host:$revision:$key", $seconds, $load);
    }
}
