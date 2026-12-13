<?php

use App\Models\CargoType;
use Inertia\Testing\AssertableInertia as Assert;

it('sorts cargo types by the shown name in the alphabet of the language', function (string $locale, string $query, array $names) {
    CargoType::factory()->create(['name' => ['uk' => 'Ґума']]);
    CargoType::factory()->create(['name' => ['uk' => 'Габарит']]);
    CargoType::factory()->create(['name' => ['uk' => 'Ящик', 'en' => 'Box']]);

    $this->withSession(['locale' => $locale])
        ->get("/admin/cargo-types?{$query}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/CargoTypes/Index', false)
            ->where('items.data', fn ($items) => collect($items)->pluck('name')->all() === $names));
})->with([
    'Ukrainian' => ['uk', 'sort=name', ['Габарит', 'Ґума', 'Ящик']],
    'Ukrainian by default' => ['uk', '', ['Габарит', 'Ґума', 'Ящик']],
    'Ukrainian descending' => ['uk', 'sort=name&direction=desc', ['Ящик', 'Ґума', 'Габарит']],
    'English with the Ukrainian fallback' => ['en', 'sort=name', ['Габарит', 'Ґума', 'Box']],
]);
