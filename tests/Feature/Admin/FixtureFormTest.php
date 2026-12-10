<?php

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fixtures\Models\Country;

it('names the language of a translation in its error', function (string $locale, string $label) {
    $country = Country::factory()->create();

    $this->from("/admin/countries/{$country->id}/edit")
        ->put("/admin/countries/{$country->id}", ['name' => ['uk' => 'Україна', $locale => str_repeat('a', 256)], 'code' => $country->code])
        ->assertSessionHasErrors(["name.{$locale}" => __('validation.max.string', ['attribute' => $label, 'max' => 255])]);
})->with([
    'English' => ['en', 'Назва (англійська)'],
    'Russian' => ['ru', 'Назва (російська)'],
]);

it('opens the form with the record and saves it back to the list with a toast', function () {
    $country = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна', 'en' => 'Ukraine']]);

    $this->get("/admin/countries/{$country->id}/edit")
        ->assertInertia(fn (Assert $page) => $page
            ->component('Countries/Edit')
            ->where('title', 'Редагування: Україна')
            ->where('country', ['name' => ['uk' => 'Україна', 'en' => 'Ukraine'], 'code' => 'UA', 'area' => null]));

    $response = $this->put("/admin/countries/{$country->id}", ['name' => ['uk' => 'Україна', 'en' => ''], 'code' => 'UA', 'area' => '603628.5'])
        ->assertRedirect('/admin/countries');

    $country->refresh();
    expect($country->name->toArray())->toBe(['uk' => 'Україна'])
        ->and($country->area)->toBe('603628.500');

    assertToast($response, 'success', 'Запис «Україна» збережено.');
});

it('creates a record from the form', function () {
    $this->post('/admin/countries', ['name' => ['uk' => 'Польща'], 'code' => 'PL', 'area' => null])
        ->assertRedirect('/admin/countries');

    expect(Country::query()->where('code', 'PL')->exists())->toBeTrue();
});
