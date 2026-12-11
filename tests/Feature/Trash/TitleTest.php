<?php

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\District;

it('shows the title the model names for the trash', function () {
    $district = District::factory()->create(['name' => ['uk' => 'Броварський', 'ru' => 'Броварской', 'en' => 'Brovary']]);
    $region = $district->region;
    $district->delete();

    $this->get('/admin/districts/trash')
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.title', "Броварський ({$region->name->get('uk')})"));
});

it('shows the name when the model names no title', function () {
    $country = Country::factory()->create();
    $country->delete();

    $this->get('/admin/countries/trash')
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.data.0.title', $country->name->get('uk')));
});
