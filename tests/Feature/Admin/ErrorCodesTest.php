<?php

beforeEach(function () {
    adminTestRoutes(function () {
        Route::get('test/forbidden', fn () => abort(403));
        Route::get('test/failure', fn () => throw new RuntimeException('Boom'));
        Route::get('test/maintenance', fn () => abort(503));
        Route::post('test/submit', fn () => 'ok');
    });
});

it('responds with not found for an unknown admin address', function () {
    $this->get('/admin/does-not-exist')->assertNotFound();
});

it('responds with the matching error code', function (string $uri, int $status) {
    $this->get($uri)->assertStatus($status);
})->with([
    'forbidden' => ['/admin/test/forbidden', 403],
    'server error' => ['/admin/test/failure', 500],
    'maintenance' => ['/admin/test/maintenance', 503],
]);

it('responds with page expired when the csrf token is missing', function () {
    enableCsrf();

    $this->post('/admin/test/submit')->assertStatus(419);
});

it('accepts a state change with a valid csrf token', function () {
    enableCsrf();

    $this->withSession(['_token' => 'token'])
        ->post('/admin/test/submit', ['_token' => 'token'])
        ->assertOk();
});
