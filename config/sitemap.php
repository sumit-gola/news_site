<?php

return [
    'publication' => env('NEWS_PUBLICATION_NAME', env('APP_NAME', 'News')),
    'language' => env('NEWS_LANGUAGE', env('APP_LOCALE', 'en')),
    'article_limit' => 50000,
    'news_limit' => 1000,
    'byte_limit' => 52428800,
];
