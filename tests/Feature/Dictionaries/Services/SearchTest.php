<?php

use App\Models\Service;
use Inertia\Testing\AssertableInertia as Assert;

it('finds a service by part of its name or its code', function (string $term, array $codes) {
    Service::factory()->create(['code' => 'express-12', 'name' => ['uk' => 'Експрес 12:00'], 'position' => 10]);
    Service::factory()->create(['code' => 'standard', 'name' => ['uk' => 'Стандарт'], 'position' => 20]);
    Service::factory()->create(['code' => 'express-city', 'name' => ['uk' => 'Доставка містом'], 'position' => 30]);

    $this->get('/admin/services?search='.urlencode($term))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Index', false)
            ->where('items.data', fn ($items) => collect($items)->pluck('code')->all() === $codes));
})->with([
    'part of the name' => ['експ', ['express-12']],
    'part of the code' => ['city', ['express-city']],
]);
