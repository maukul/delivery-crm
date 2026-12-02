<?php

it('hides admin pages outside the local environment', function (string $environment) {
    app()->detectEnvironment(fn () => $environment);

    $this->get('/admin')->assertNotFound();
    $this->withSession(['_token' => 'token'])
        ->put('/admin/locale', ['locale' => 'en', '_token' => 'token'])
        ->assertNotFound();

    expect(session('locale'))->toBeNull();
})->with(['production', 'staging']);

it('opens admin pages in the local environment', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->get('/admin')->assertOk();
});
