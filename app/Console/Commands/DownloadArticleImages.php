<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class DownloadArticleImages extends Command
{
    protected $signature = 'articles:download-images';

    protected $description = 'Download remote article featured images to storage/app/article-images';

    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
        'image/svg+xml' => 'svg',
        'image/bmp' => 'bmp',
        'image/tiff' => 'tiff',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
    ];

    public function handle(): int
    {
        $directory = storage_path('app/article-images');
        $articles = DB::table('articles')->whereNotNull('featured_image')->lazyById(250, 'id');
        $downloaded = $existing = $skipped = $failed = 0;
        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);

        foreach ($articles->chunk(48) as $chunk) {
            $pending = [];
            foreach ($chunk as $article) {
                $url = trim($article->featured_image);
                if (str_starts_with($url, '//')) {
                    $url = 'https:'.$url;
                }

                if (! preg_match('~^https?://~i', $url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
                    $skipped++;

                    continue;
                }

                File::ensureDirectoryExists($directory);
                $destination = $directory.'/'.$article->id.'-'.hash('sha256', $url);
                if (glob($destination.'.*')) {
                    $existing++;

                    continue;
                }

                $temporary = tempnam($directory, 'image-');
                if ($temporary === false) {
                    $failed++;
                    $this->warn("Article {$article->id}: Could not create a temporary file.");

                    continue;
                }

                $pending[$article->id] = compact('url', 'destination', 'temporary');
            }

            try {
                $responses = Http::pool(function (Pool $pool) use ($pending): void {
                    foreach ($pending as $id => $image) {
                        $pool->as((string) $id)->connectTimeout(5)->timeout(15)->withOptions([
                            'allow_redirects' => ['max' => 5, 'protocols' => ['http', 'https']],
                            'sink' => $image['temporary'],
                        ])->get($image['url']);
                    }
                }, concurrency: 12);

                foreach ($pending as $id => $image) {
                    $temporary = $image['temporary'];
                    $destination = $image['destination'];
                    try {
                        $response = $responses[$id];
                        if ($response instanceof Throwable) {
                            throw $response;
                        }
                        if (! $response->successful()) {
                            throw new RuntimeException('HTTP '.$response->status());
                        }

                        $extension = self::EXTENSIONS[$fileInfo->file($temporary)] ?? null;
                        if ($extension === null) {
                            throw new RuntimeException('The response was empty or was not a supported image.');
                        }

                        if (! File::move($temporary, $destination.'.'.$extension)) {
                            throw new RuntimeException('Could not save the image.');
                        }

                        $downloaded++;
                    } catch (Throwable $exception) {
                        $failed++;
                        $reason = $exception instanceof RuntimeException && get_class($exception) === RuntimeException::class
                            ? $exception->getMessage()
                            : class_basename($exception);
                        $this->warn("Article {$id}: {$reason}");
                    }
                }
            } finally {
                foreach ($pending as $image) {
                    if (is_file($image['temporary'])) {
                        File::delete($image['temporary']);
                    }
                }
            }
        }

        $this->info("Downloaded: {$downloaded}, already present: {$existing}, skipped non-URLs: {$skipped}, failed: {$failed}");
        $this->line($directory);

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
