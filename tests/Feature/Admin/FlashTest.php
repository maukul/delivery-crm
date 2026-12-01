<?php

use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    adminTestRoutes(function () {
        Route::post('test/action', fn () => redirect('/admin')->with('flash', [
            'type' => 'success',
            'message' => 'Saved',
        ]));
    });
});

it('passes a one-time message to the next page only', function () {
    $this->post('/admin/test/action')->assertRedirect('/admin');

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('flash', ['type' => 'success', 'message' => 'Saved'])
        );

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page->where('flash', null));
});
