<?php

use Tests\Fixtures\Models\Country;

it('removes a translation saved empty', function () {
    $country = Country::factory()->create(['name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);

    $this->putJson(route('test.translations.countries.update', $country), [
        'name' => ['uk' => 'Київ', 'en' => ''],
    ])->assertOk();

    expect($country->fresh()->name->toArray())->toBe(['uk' => 'Київ']);
});

it('rejects a required translation of spaces and keeps the record', function () {
    $country = Country::factory()->create(['name' => ['uk' => 'Київ']]);

    $this->putJson(route('test.translations.countries.update', $country), [
        'name' => ['uk' => '   '],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name.uk']);

    expect($country->fresh()->name->toArray())->toBe(['uk' => 'Київ']);
});

it('trims translations before saving', function (string $input) {
    $this->postJson(route('test.translations.countries.store'), [
        'name' => ['uk' => $input],
    ])->assertCreated();

    expect(Country::sole()->name->toArray())->toBe(['uk' => 'Київ']);
})->with([
    'spaces' => '  Київ ',
    'vertical tab and form feed' => "\vКиїв\f",
]);
