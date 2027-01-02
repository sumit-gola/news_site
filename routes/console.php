<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('sitemap:generate')->hourly()->withoutOverlapping();
Schedule::command('sitemap:generate --if-needed')->everyMinute()->skip(fn () => now()->minute === 0)->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('wayfinder:generate-locked {--with-form}', function () {
    // Hot updates and builds can otherwise write the same TypeScript files concurrently.
    $lock = fopen(storage_path('framework/cache/wayfinder.lock'), 'c');
    if (! $lock || ! flock($lock, LOCK_EX)) {
        throw new RuntimeException('Could not lock Wayfinder output.');
    }

    try {
        return $this->call('wayfinder:generate', ['--with-form' => $this->option('with-form')]);
    } finally {
        fclose($lock);
    }
})->purpose('Serialize Wayfinder generation for Vite');
