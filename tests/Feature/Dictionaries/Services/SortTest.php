<?php

use App\Models\Service;
use Inertia\Testing\AssertableInertia as Assert;

it('sorts services by code, name or position', function (string $query, array $codes) {
    Service::factory()->create(['code' => 'standard', 'name' => ['uk' => 'Стандарт'], 'position' => 10]);
    Service::factory()->create(['code' => 'aviation-express', 'name' => ['uk' => 'Авіа Експрес'], 'position' => 80]);
    Service::factory()->create(['code' => 'freight', 'name' => ['uk' => 'Фрахт'], 'position' => 50]);

    $this->get("/admin/services?{$query}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Index', false)
            ->where('items.data', fn ($items) => collect($items)->pluck('code')->all() === $codes));
})->with([
    'code' => ['sort=code', ['aviation-express', 'freight', 'standard']],
    'code descending' => ['sort=code&direction=desc', ['standard', 'freight', 'aviation-express']],
    'name' => ['sort=name', ['aviation-express', 'standard', 'freight']],
    'position descending' => ['sort=position&direction=desc', ['aviation-express', 'freight', 'standard']],
    'unknown column' => ['sort=volumetric_factor', ['standard', 'freight', 'aviation-express']],
]);
