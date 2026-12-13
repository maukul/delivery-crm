<?php

use App\Models\Service;
use Inertia\Testing\AssertableInertia as Assert;

it('orders services of the same position by name', function () {
    Service::factory()->create(['name' => ['uk' => 'Стандарт'], 'position' => 10]);
    Service::factory()->create(['name' => ['uk' => 'Авіа Експрес'], 'position' => 10]);

    $this->get('/admin/services')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Index', false)
            ->where('items.data.0.name', 'Авіа Експрес')
            ->where('items.data.1.name', 'Стандарт'));
});

it('offers the next position after the last active service', function (array $positions, int $next) {
    foreach ($positions as $position) {
        Service::factory()->create(['position' => $position]);
    }

    $this->get('/admin/services/create')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Create', false)
            ->where('service.position', $next));
})->with([
    'no services' => [[], 10],
    'two services' => [[10, 80], 90],
    'near the limit' => [[9995], 9999],
]);

it('does not count services in the trash for the next position', function () {
    Service::factory()->create(['position' => 10]);
    Service::factory()->create(['position' => 500])->delete();

    $this->get('/admin/services/create')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Create', false)
            ->where('service.position', 20));
});
