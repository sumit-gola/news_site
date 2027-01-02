<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <script async src="https://www.googletagmanager.com/gtm.js?id=GTM-PGRFNW7T"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
        </script>
        <meta name="google-site-verification" content="VC_ZZW_4C-L68emuAYRfwz4JSZfRdCWup7qunoHLquo" />
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @if ($page['component'] === 'public/ArticleShow')
            @include('article-preview', ['preview' => $page['props']['preview']])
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

        <title inertia>{{ $page['props']['preview']['title'] ?? config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/logo5.png" type="image/png">
        <link rel="icon" href="/logo5.webp" type="image/webp">
        <link rel="apple-touch-icon" href="/logo5.png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @if (str_starts_with($page['component'], 'public/'))
            @include('news-preloader')
        @endif
        @inertia
    </body>
</html>
