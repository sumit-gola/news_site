<style>
    #news-boot {
        position: fixed;
        inset: 0;
        z-index: 1100;
        display: grid;
        place-content: center;
        gap: 18px;
        background: white;
        pointer-events: none;
        transition: opacity 160ms ease-out;
    }
    .dark #news-boot { background: #030712; }
    #news-boot::before {
        content: "";
        width: 176px;
        height: 80px;
        background: url('/logo5.webp') center / contain no-repeat;
    }
    #news-boot::after {
        content: "";
        height: 3px;
        border-radius: 3px;
        background: linear-gradient(#c00, #c00) no-repeat center / 40% 100%, #8883;
        animation: news-load 1s ease-in-out infinite alternate;
    }
    @keyframes news-load { from { background-position: left; } to { background-position: right; } }
    @media (prefers-reduced-motion: reduce) {
        #news-boot, #news-boot::after { animation: none; transition: none; }
    }
</style>
<div id="news-boot" role="status" aria-label="Loading Tejyug News"></div>
<noscript><style>#news-boot { display: none } #news-retry { display: block }</style></noscript>
<section id="news-retry" class="mx-auto max-w-3xl space-y-4 p-6" hidden>
    <nav><a href="/">Tejyug News</a> · <a href="/news">Latest news</a></nav>
    <p>The interactive site hasn’t loaded. <a href="{{ request()->fullUrl() }}">Retry</a></p>
    @php
        $story = $page['props']['article'] ?? $page['props']['page'] ?? null;
        $headlines = $page['props']['latest'] ?? $page['props']['articles']['data'] ?? [];
    @endphp
    @if ($story)
        <h1>{{ $story['title'] ?? '' }}</h1>
        <p>{{ html_entity_decode(strip_tags(implode(' ', (array) ($story['content'] ?? ''))), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</p>
    @endif
    @foreach ($headlines as $headline)
        <p><a href="{{ route('news.show', $headline['slug']) }}">{{ $headline['title'] }}</a></p>
    @endforeach
</section>
<script>
    (() => {
        const boot = document.getElementById('news-boot');
        const timeout = setTimeout(() => {
            boot.remove();
            if (!document.querySelector('#app > *')) {
                document.getElementById('news-retry').hidden = false;
            }
        }, 8000);
        document.addEventListener('news:ready', () => {
            clearTimeout(timeout);
            document.getElementById('news-retry').hidden = true;
            boot.style.opacity = '0';
            setTimeout(() => boot.remove(), 180);
        }, { once: true });
    })();
</script>
