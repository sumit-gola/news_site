<?php

namespace App\Http\Controllers;

use App\Services\Sitemaps;
use Illuminate\Http\Response;

final class SitemapController
{
    public function __invoke(Sitemaps $maps, string $file): Response
    {
        $kind = 'index';
        $page = 1;
        if ($file !== 'sitemap') {
            preg_match('/^(?:sitemap-(articles|pages|categories|authors|tags)|news-sitemap)(?:-(\d+))?$/', $file, $matches);
            $kind = ($matches[1] ?? '') ?: 'news';
            $page = (int) ($matches[2] ?? 1);
        }

        return response($maps->xml($kind, $page), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
