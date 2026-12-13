<?php

use App\Models\DeliveryType;
use Inertia\Testing\AssertableInertia as Assert;

it('finds a delivery type by its code or its name', function (string $term, array $codes) {
    DeliveryType::factory()->create(['code' => 'COD', 'name' => ['uk' => 'Накладений платіж']]);
    DeliveryType::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Доставка до поштомата']]);

    $this->get('/admin/delivery-types?search='.urlencode($term))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/DeliveryTypes/Index', false)
            ->where('items.data', fn ($items) => collect($items)->pluck('code')->all() === $codes));
})->with([
    'part of the code' => ['cod', ['COD']],
    'part of the name' => ['платіж', ['COD']],
    'a whole two-letter code' => ['pl', ['PL']],
    'one letter' => ['p', ['COD', 'PL']],
]);
