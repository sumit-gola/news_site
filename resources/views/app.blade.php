@php($seo = $page['props']['seo'] ?? null)
<!DOCTYPE html>
<html lang="{{ $seo['lang'] ?? str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <script async src="https://www.googletagmanager.com/gtm.js?id=GTM-PGRFNW7T"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
        </script>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @if ($seo)
            @include('article-preview')
        @else
            <meta inertia name="robots" content="noindex,nofollow">
        @endif
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <title inertia>{{ $seo['title'] ?? config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/logo5.png" type="image/png">
        <link rel="icon" href="/logo5.webp" type="image/webp">
        <link rel="apple-touch-icon" href="/logo5.png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600&display=swap" rel="stylesheet" />

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @if ($seo && !auth()->check())
            @inertiaHead
        @else
            @php($__inertiaSsrDispatched = true)
            @php($__inertiaSsrResponse = null)
        @endif
    </head>
    <body class="font-sans antialiased">
        @if ($seo && ! $__inertiaSsrResponse)
            @include('news-preloader')
        @endif
        @inertia
    </body>
</html>
