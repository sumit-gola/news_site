<meta property="og:image" content="{{ $preview['image'] }}" inertia>
@if ($preview['imageInfo'])
    <meta property="og:image:type" content="{{ $preview['imageInfo']['type'] }}" inertia>
    <meta property="og:image:width" content="{{ $preview['imageInfo']['width'] }}" inertia>
    <meta property="og:image:height" content="{{ $preview['imageInfo']['height'] }}" inertia>
@endif
<link rel="image_src" href="{{ $preview['image'] }}" inertia>
<meta inertia property="og:type" content="article">
<meta inertia property="og:site_name" content="{{ $preview['site'] }}">
<meta inertia property="og:title" content="{{ $preview['title'] }}">
<meta inertia property="og:description" content="{{ $preview['description'] }}">
<meta inertia property="og:url" content="{{ $preview['url'] }}">
<meta inertia property="og:image:alt" content="{{ $page['props']['article']['title'] }}">
<meta inertia name="twitter:card" content="summary_large_image">
<meta inertia name="twitter:title" content="{{ $preview['title'] }}">
<meta inertia name="twitter:description" content="{{ $preview['description'] }}">
<meta inertia name="twitter:image" content="{{ $preview['image'] }}">
