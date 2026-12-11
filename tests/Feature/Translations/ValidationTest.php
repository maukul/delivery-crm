<?php

use Tests\Fixtures\Models\Country;

it('rejects an invalid translation with an error on its locale', function (mixed $name, string $errorKey) {
    $this->postJson(route('test.translations.countries.store'), ['name' => $name])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$errorKey]);

    expect(Country::count())->toBe(0);
})->with([
    'empty uk' => [['uk' => ''], 'name.uk'],
    'missing uk' => [['ru' => 'x'], 'name.uk'],
    'unknown locale' => [['uk' => 'x', 'de' => 'y'], 'name.de'],
    'uk longer than the maximum' => [['uk' => str_repeat('ї', 256)], 'name.uk'],
    'ru longer than the maximum' => [['uk' => 'x', 'ru' => str_repeat('ї', 256)], 'name.ru'],
    'not a set of translations' => ['Київ', 'name'],
]);

it('accepts a valid translation', function (array $name) {
    $this->postJson(route('test.translations.countries.store'), ['name' => $name])
        ->assertCreated();

    expect(Country::sole()->name->toArray())->toBe($name);
})->with([
    'uk only' => [['uk' => 'x']],
    'uk at the maximum length' => [['uk' => str_repeat('ї', 255)]],
    'all locales' => [['uk' => 'Київ', 'ru' => 'Киев', 'en' => 'Kyiv']],
]);

it('requires every locale the field marks as required', function () {
    $country = Country::factory()->create();

    $this->postJson(route('test.translations.regions.store'), [
        'fixture_country_id' => $country->id,
        'name' => ['uk' => 'Київ'],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name.en'])
        ->assertJsonMissingValidationErrors(['name.uk']);
});

it('accepts an optional translations field left empty', function (mixed $nickname) {
    $this->postJson(route('test.translations.countries.store'), ['name' => ['uk' => 'Київ'], 'nickname' => $nickname])
        ->assertCreated();

    expect(Country::sole()->nickname)->toBeNull();
})->with([
    'null' => [null],
    'no translations' => [[]],
    'only empty translations' => [['uk' => ' ', 'en' => '']],
]);

it('requires uk once an optional translations field is filled', function () {
    $this->postJson(route('test.translations.countries.store'), ['name' => ['uk' => 'Київ'], 'nickname' => ['ru' => 'Мать городов']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nickname.uk']);

    expect(Country::count())->toBe(0);
});
