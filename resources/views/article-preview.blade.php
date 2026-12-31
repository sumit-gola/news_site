<link inertia rel="canonical" href="{{ $seo['url'] }}">
@foreach ($seo['meta'] as $key => $value)
    <meta inertia name="{{ $key }}" content="{{ $value }}">
@endforeach
@foreach ($seo['og'] as $key => $value)
    <meta inertia property="{{ $key }}" content="{{ $value }}">
@endforeach
<script id="news-schema" type="application/ld+json">@json($seo['schema'])</script>
