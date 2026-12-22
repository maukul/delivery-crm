<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;

beforeEach(function () {
    app()->setLocale('uk');

    $this->country = Country::factory()->create(['code' => 'UA']);
    $this->region = Region::factory()->for($this->country)->create();
    $this->settlement = Settlement::factory()->inRegion($this->region)->create();
    $this->streetType = StreetType::factory()->create();
});

/**
 * A valid form of each geography dictionary, its model and the records
 * that exist before the test saves it.
 *
 * @return array{form: array<string, mixed>, model: class-string, before: int}
 */
function geoValidationForm(string $resource): array
{
    $test = test();

    return match ($resource) {
        'countries' => ['form' => ['name' => ['uk' => 'Польща'], 'code' => 'PL'], 'model' => Country::class, 'before' => 1],
        'regions' => ['form' => ['name' => ['uk' => 'Нова'], 'country_id' => $test->country->id], 'model' => Region::class, 'before' => 1],
        'districts' => ['form' => ['name' => ['uk' => 'Новий'], 'region_id' => $test->region->id], 'model' => District::class, 'before' => 0],
        'settlements' => ['form' => ['name' => ['uk' => 'Нове'], 'country_id' => $test->country->id], 'model' => Settlement::class, 'before' => 1],
        'streets' => ['form' => ['name' => ['uk' => 'Нова'], 'settlement_id' => $test->settlement->id], 'model' => Street::class, 'before' => 0],
        'street-types' => ['form' => ['name' => ['uk' => 'площа'], 'short_name' => ['uk' => 'пл.']], 'model' => StreetType::class, 'before' => 1],
    };
}

/**
 * Every translated field of the «Fields» table: resource, field, the
 * longest text in a language, and whether the field may stay empty.
 *
 * @return array<string, array{string, string, int, bool}>
 */
function geoTranslatedFields(): array
{
    return [
        'country name' => ['countries', 'name', 255, false],
        'region name' => ['regions', 'name', 255, false],
        'district name' => ['districts', 'name', 255, false],
        'settlement name' => ['settlements', 'name', 255, false],
        'settlement kind' => ['settlements', 'kind', 100, true],
        'settlement short kind' => ['settlements', 'kind_short', 20, true],
        'street name' => ['streets', 'name', 255, false],
        'street type name' => ['street-types', 'name', 100, false],
        'street type short name' => ['street-types', 'short_name', 20, false],
    ];
}

it('checks every translated field for its Ukrainian text and length', function (string $resource, string $field, int $max, bool $optional, Closure $value, ?string $failingLocale) {
    ['form' => $form, 'model' => $model, 'before' => $before] = geoValidationForm($resource);

    $response = $this->post("/admin/geo/{$resource}", [...$form, $field => $value($max)]);

    if ($failingLocale === null) {
        $response->assertSessionHasNoErrors();
        expect($model::query()->count())->toBe($before + 1);
    } else {
        $response->assertSessionHasErrors("{$field}.{$failingLocale}");
        expect($model::query()->count())->toBe($before);
    }
})->with(geoTranslatedFields())->with([
    'other languages only' => [fn (int $max) => ['ru' => 'Текст', 'en' => 'Text'], 'uk'],
    'longer than the maximum' => [fn (int $max) => ['uk' => str_repeat('я', $max + 1)], 'uk'],
    'the maximum' => [fn (int $max) => ['uk' => str_repeat('я', $max)], null],
    'longer than the maximum in another language' => [fn (int $max) => ['uk' => 'я', 'en' => str_repeat('a', $max + 1)], 'en'],
]);

it('saves an optional translated field left empty and needs any other', function (string $resource, string $field, int $max, bool $optional) {
    ['form' => $form, 'model' => $model, 'before' => $before] = geoValidationForm($resource);

    $response = $this->post("/admin/geo/{$resource}", [...$form, $field => ['uk' => ' ', 'ru' => '', 'en' => '']]);

    if ($optional) {
        $response->assertSessionHasNoErrors();
        expect($model::query()->latest('id')->first()->{$field})->toBeNull();
    } else {
        $response->assertSessionHasErrors($field);
        expect($model::query()->count())->toBe($before);
    }
})->with(geoTranslatedFields());

it('names every field of a form in its messages by its label', function (string $locale) {
    $forms = [
        'regions' => [],
        'districts' => [],
        'settlements' => [
            'region_id' => 'x',
            'district_id' => 'x',
            'kind' => ['uk' => str_repeat('а', 101)],
            'kind_short' => ['uk' => str_repeat('а', 21)],
            'aliases' => [str_repeat('а', 256)],
            'postal_codes' => array_fill(0, 51, ['code' => '07400']),
        ],
        'street-types' => [],
        'streets' => ['street_type_id' => 'x'],
    ];

    foreach ($forms as $resource => $form) {
        $this->withSession(['locale' => $locale])->post("/admin/geo/{$resource}", $form)->assertSessionHasErrors();

        foreach (session('errors')->getBag('default')->all() as $message) {
            expect($message)->not->toMatch('/\\b(id|name|kind|short|aliases|postal codes|postal_codes)\\b(?! code)|\\.\\d|\\.(uk|ru|en)\\b/');
        }
    }
})->with(['uk', 'ru']);

it('has a label for the messages of every geography field in every language', function (string $locale) {
    $attributes = trans('validation.attributes', locale: $locale);
    $translated = array_merge(...array_map(fn (string $field): array => ["{$field}.uk", "{$field}.ru", "{$field}.en"], ['name', 'kind', 'kind_short', 'short_name']));

    expect(array_diff([
        ...$translated,
        'country_id', 'region_id', 'district_id', 'settlement_id', 'street_type_id', 'postal_code',
        'aliases', 'aliases.*', 'postal_codes', 'postal_codes.*.code',
    ], array_keys($attributes)))->toBe([]);
})->with(['uk', 'ru', 'en']);
