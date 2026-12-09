<?php

use App\Support\Admin\Toast;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    adminTestRoutes(function () {
        Route::post('test/action', function () {
            Toast::push(Toast::SUCCESS, 'Saved');
            Toast::push(Toast::WARNING, 'Check the address');

            return redirect('/admin');
        });
    });
});

it('passes every toast of an action to the next page only', function () {
    $this->post('/admin/test/action')->assertRedirect('/admin');

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->hasFlash('toasts', [
                ['tone' => 'success', 'message' => 'Saved'],
                ['tone' => 'warning', 'message' => 'Check the address'],
            ])
            ->missing('flash')
        );

    $this->get('/admin')
        ->assertInertia(fn (Assert $page) => $page->missingFlash('toasts'));
});
