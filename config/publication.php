<?php

return [
    'email' => env('PUBLICATION_EMAIL'),
    'profiles' => array_values(array_filter(array_map('trim', explode(',', env('PUBLICATION_PROFILES', ''))),
        static fn (string $url) => str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL))),
];
