<?php

namespace App\Http\Controllers;

use App\Services\SitemapService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SitemapController extends Controller
{
    private const XML = ['Content-Type' => 'application/xml; charset=UTF-8'];

    public function robots(SitemapService $service): Response
    {
        return response("User-agent: *\nDisallow:\nSitemap: ".$service->url('sitemap.index')."\n",
            200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function index(SitemapService $service): Response
    {
        return response($service->index(), 200, self::XML);
    }

    public function show(SitemapService $service, string $feed): StreamedResponse
    {
        $blocks = $service->page($feed);
        abort_if($blocks === null, 404);

        return response()->stream(function () use ($blocks) {
            foreach ($blocks as $block) {
                echo gzdecode(base64_decode($block));
            }
        }, 200, self::XML);
    }
}
