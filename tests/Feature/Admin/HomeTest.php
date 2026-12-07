<?php

use Inertia\Testing\AssertableInertia as Assert;

it('opens the service page on the admin ui stack', function () {
    $this->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Home')
            ->where('title', __('admin.home.title'))
            ->where('version', config('app.version'))
        );
});

it('shares the system version with admin pages', function () {
    config(['app.version' => '1.2.3']);

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page->where('app.version', '1.2.3'));
});

it('sends the root url to the admin', function () {
    $this->get('/')
        ->assertStatus(302)
        ->assertRedirect('/admin');
});
