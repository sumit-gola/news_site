<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class NewsImages
{
    private function source(?string $path): ?array
    {
        if (! $path || Str::startsWith($path, ['http:', 'https:', '//']) || str_contains($path, "\0")) {
            return null;
        }
        $root = realpath(Storage::disk('public')->path(''));
        $file = $root ? realpath($root.'/'.preg_replace('#^storage/#', '', ltrim($path, '/'))) : false;
        if (! $file || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }
        $key = sha1(substr($file, strlen($root)).filemtime($file).':'.filesize($file));
        $dir = $root.'/news-images/'.$key;

        return [$file, $key, $dir];
    }

    public function info(?string $path): ?array
    {
        $source = $this->source($path);
        if (! $source) {
            return null;
        }
        [$file,$key,$dir] = $source;
        $size = @getimagesize($file);
        if (! $size) {
            return null;
        }

        $result = ['width' => $size[0], 'height' => $size[1], 'formats' => []];
        if (is_file($dir.'/sizes.json')) {
            $result['base'] = asset('storage/news-images/'.$key);
            $result['formats'] = File::json($dir.'/sizes.json');
        }

        return $result;
    }

    public function generate(?string $path): bool
    {
        $source = $this->source($path);
        if (! $source) {
            return false;
        }
        [$file,,$dir] = $source;
        if (is_file($dir.'/sizes.json')) {
            return false;
        }
        $size = @getimagesize($file);
        if (! $size || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] * $size[1] > 16000000 || filesize($file) > 20000000) {
            return false;
        }
        $image = imagecreatefromstring(file_get_contents($file));
        if (! $image) {
            throw new RuntimeException('Image decode failed');
        }
        File::ensureDirectoryExists($dir);
        $formats = [];
        foreach (array_unique([320, 480, 640, 768, 960, 1200, 1600, min(1600, $size[0])]) as $width) {
            if ($width > $size[0]) {
                continue;
            }
            $height = max(1, (int) round($width * $size[1] / $size[0]));
            $scaled = imagecreatetruecolor($width, $height);
            imagealphablending($scaled, false);
            imagesavealpha($scaled, true);
            imagecopyresampled($scaled, $image, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
            foreach (['webp' => 82, 'avif' => 60] as $extension => $quality) {
                $encode = 'image'.$extension;
                if (! function_exists($encode)) {
                    continue;
                }
                $target = "$dir/$width.$extension";
                if (! $encode($scaled, $target, $quality) || ! @getimagesize($target)) {
                    throw new RuntimeException('Image encode failed');
                }
                $formats[$extension][] = $width;
            }
        }
        if (! $formats) {
            throw new RuntimeException('No WebP or AVIF encoder available');
        }
        File::replace($dir.'/sizes.json', json_encode($formats, JSON_THROW_ON_ERROR));

        return true;
    }
}
