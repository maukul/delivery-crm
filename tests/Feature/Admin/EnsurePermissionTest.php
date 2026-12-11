<?php

use App\Support\Admin\PermissionChecker;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Admin\FakePermissions;

it('forbids a page without the permission and shows the error page', function () {
    config(['app.debug' => false]);
    $this->app->instance(PermissionChecker::class, new FakePermissions([]));

    $this->get('/admin/test/guarded')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Error')->where('status', 403));
});

it('forbids a change without the permission', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(['test.other']));

    $this->post('/admin/test/guarded')->assertForbidden();
});

it('lets the request through with the permission', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(['test.guarded']));

    $this->get('/admin/test/guarded')->assertOk();
});

it('lets every request through until staff roles exist', function () {
    $this->get('/admin/test/guarded')->assertOk();
});
