<?php

use Inertia\Testing\AssertableInertia as Assert;

it('opens the home page titled home', function () {
    $this->get('/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Home')
            ->where('title', 'Головна')
            ->missing('name')
            ->missing('version')
        );
});

it('shares the product name from the deployment settings', function () {
    config(['app.name' => 'Courier Desk']);

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page->where('app.name', 'Courier Desk'));
});

it('shares the menu and no breadcrumbs on home', function () {
    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('menu.0.entries.0.key', 'home')
            ->where('menu.0.entries.0.active', true)
            ->where('breadcrumbs', [])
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
