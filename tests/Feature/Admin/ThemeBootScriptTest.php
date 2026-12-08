<?php

it('sets the saved theme before styles and scripts load', function () {
    $template = file_get_contents(resource_path('views/app.blade.php'));

    $boot = strpos($template, 'dcrm.theme');

    expect($boot)->not->toBeFalse()
        ->and($boot)->toBeLessThan(strpos($template, '@vite'))
        ->and($boot)->toBeLessThan(strpos($template, '@inertiaHead'));
});

it('sends the theme script with every admin page', function () {
    $html = $this->get('/admin')->assertOk()->getContent();

    expect($html)
        ->toContain("localStorage.getItem('dcrm.theme')")
        ->toContain("localStorage.getItem('dcrm.sidebar')");
});

it('adds the first frame probe only when browser tests ask for it', function () {
    expect($this->get('/admin')->getContent())->not->toContain('__firstFrame');

    config(['app.first_frame_probe' => true]);

    expect($this->get('/admin')->getContent())->toContain('__firstFrame');
});
