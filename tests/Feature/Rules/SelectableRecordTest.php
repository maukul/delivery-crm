<?php

use App\Rules\SelectableRecord;
use Illuminate\Support\Facades\Validator;
use Tests\Fixtures\Models\Country;

/**
 * Whether the value passes the rule after `bail` and `integer`.
 */
function selectable(mixed $value, ?int $current = null): bool
{
    return Validator::make(
        ['country' => $value],
        ['country' => ['bail', 'integer', new SelectableRecord(Country::class, $current)]],
    )->passes();
}

it('accepts a record that may be selected', function () {
    $country = Country::factory()->create();

    expect(selectable($country->id))->toBeTrue()
        ->and(selectable((string) $country->id))->toBeTrue();
});

it('rejects a record in the trash or one that does not exist', function () {
    $trashed = Country::factory()->create();
    $trashed->delete();

    expect(selectable($trashed->id))->toBeFalse()
        ->and(selectable($trashed->id + 1000))->toBeFalse()
        ->and(selectable('abc'))->toBeFalse();
});

it('keeps the value already saved even when it may not be selected any more', function () {
    $trashed = Country::factory()->create();
    $trashed->delete();

    expect(selectable($trashed->id, current: $trashed->id))->toBeTrue()
        ->and(selectable((string) $trashed->id, current: $trashed->id))->toBeTrue()
        ->and(selectable($trashed->id + 1000, current: $trashed->id + 1000))->toBeFalse();
});

it('explains the error in the interface language', function (string $locale, string $message) {
    app()->setLocale($locale);

    $errors = Validator::make(['country' => 999], ['country' => [new SelectableRecord(Country::class)]])->errors();

    expect($errors->first('country'))->toBe($message);
})->with([
    'uk' => ['uk', 'Вибраний запис недоступний.'],
    'ru' => ['ru', 'Выбранная запись недоступна.'],
    'en' => ['en', 'The selected record is not available.'],
]);
