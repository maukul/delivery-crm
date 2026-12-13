<?php

use App\Models\Currency;
use Inertia\Testing\AssertableInertia as Assert;

it('finds a currency by its code or its name', function (string $term, array $codes) {
    Currency::factory()->create(['code' => 'USD', 'name' => ['uk' => 'Долар США']]);
    Currency::factory()->create(['code' => 'EUR', 'name' => ['uk' => 'Євро']]);

    $this->get('/admin/currencies?search='.urlencode($term))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Currencies/Index', false)
            ->where('search', $term)
            ->where('items.data', fn ($items) => collect($items)->pluck('code')->all() === $codes));
})->with([
    'code in small letters' => ['usd', ['USD']],
    'part of the name' => ['євр', ['EUR']],
    'one letter' => ['u', ['EUR', 'USD']],
]);
