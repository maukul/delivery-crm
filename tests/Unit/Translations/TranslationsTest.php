<?php

use App\Support\Translations\InvalidTranslations;
use App\Support\Translations\Translations;

it('accepts a valid value', function (array $value) {
    expect(Translations::from($value)->toArray())->toBe($value);
})->with([
    'uk only' => [['uk' => 'Київ']],
    'uk and en' => [['uk' => 'Київ', 'en' => 'Kyiv']],
    'all locales' => [['uk' => 'Київ', 'ru' => 'Киев', 'en' => 'Kyiv']],
]);

it('rejects an invalid value with its reason and locale', function (array $value, string $reason, ?string $locale) {
    expect(fn () => Translations::from($value))->toThrow(
        function (InvalidTranslations $exception) use ($reason, $locale) {
            expect($exception->reason)->toBe($reason)
                ->and($exception->locale)->toBe($locale);
        },
    );
})->with([
    'unknown locale' => [['uk' => 'Київ', 'de' => 'Kiew'], 'unknown_locale', 'de'],
    'missing uk' => [['ru' => 'Киев'], 'missing_required', 'uk'],
    'empty set' => [[], 'missing_required', 'uk'],
    'empty text' => [['uk' => ''], 'empty_value', 'uk'],
    'whitespace only' => [['uk' => " \t\n\r\v\f"], 'empty_value', 'uk'],
    'null text' => [['uk' => 'Київ', 'en' => null], 'not_string', 'en'],
    'nested object' => [['uk' => ['x' => 'Київ']], 'not_string', 'uk'],
    'number text' => [['uk' => 42], 'not_string', 'uk'],
    'list' => [['Київ'], 'not_object', null],
]);

it('requires every locale the field marks as required', function () {
    expect(fn () => Translations::from(['uk' => 'Київ'], ['uk', 'en']))->toThrow(
        function (InvalidTranslations $exception) {
            expect($exception->reason)->toBe(InvalidTranslations::MISSING_REQUIRED)
                ->and($exception->locale)->toBe('en');
        },
    );

    expect(Translations::from(['uk' => 'Київ', 'en' => 'Kyiv'], ['uk', 'en'])->has('en'))->toBeTrue();
});

it('shows the interface language and falls back to uk', function (string $locale, string $expected) {
    $name = Translations::from(['uk' => 'Київ', 'en' => 'Kyiv']);

    expect($name->get($locale))->toBe($expected);

    app()->setLocale($locale);

    expect($name->get())->toBe($expected)
        ->and((string) $name)->toBe($expected);
})->with([
    'en' => ['en', 'Kyiv'],
    'ru' => ['ru', 'Київ'],
    'uk' => ['uk', 'Київ'],
]);

it('tells which locales have a translation', function () {
    $name = Translations::from(['uk' => 'Київ', 'en' => 'Kyiv']);

    expect($name->has('uk'))->toBeTrue()
        ->and($name->has('en'))->toBeTrue()
        ->and($name->has('ru'))->toBeFalse();
});

it('orders locales as the configuration does', function () {
    $name = Translations::from(['en' => 'Kyiv', 'ru' => 'Киев', 'uk' => 'Київ']);

    expect(array_keys($name->toArray()))->toBe(['uk', 'ru', 'en']);
});

it('encodes json without escaping cyrillic', function () {
    $name = Translations::from(['en' => 'Kyiv', 'uk' => 'Київ']);

    expect($name->toJson())->toBe('{"uk":"Київ","en":"Kyiv"}')
        ->and(json_encode($name, JSON_UNESCAPED_UNICODE))->toBe('{"uk":"Київ","en":"Kyiv"}');
});

it('normalizes request input', function (mixed $input, mixed $expected) {
    expect(Translations::normalize($input))->toBe($expected);
})->with([
    'trims edges' => [['uk' => '  Київ '], ['uk' => 'Київ']],
    'trims vertical tab and form feed' => [['uk' => "\v Київ \f"], ['uk' => 'Київ']],
    'drops empty and null' => [['uk' => 'Київ', 'ru' => null, 'en' => '  '], ['uk' => 'Київ']],
    'keeps unknown locales' => [['uk' => 'Київ', 'de' => 'Kiew'], ['uk' => 'Київ', 'de' => 'Kiew']],
    'keeps non-string values' => [['uk' => 42], ['uk' => 42]],
    'leaves non-array input' => ['Київ', 'Київ'],
]);
