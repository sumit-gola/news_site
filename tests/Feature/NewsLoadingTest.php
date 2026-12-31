<?php

test('the news preloader is limited to initial public documents', function () {
    $this->withoutVite();

    $response = $this->get('/about-us')->assertOk()
        ->assertSeeInOrder(['id="news-boot"', 'id="app"'], false);
    $this->get('/login')->assertOk()->assertDontSee('news-boot');
    $this->get('/about-us', [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $response->viewData('page')['version'] ?? '',
    ])
        ->assertHeader('X-Inertia', 'true')
        ->assertDontSee('news-boot');
});
