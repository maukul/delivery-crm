<?php

use App\Rules\PostalCode;
use Illuminate\Support\Facades\Validator;

function postalCodePasses(string $input, ?string $country): bool
{
    return Validator::make(
        ['code' => PostalCode::normalize($input)],
        ['code' => [new PostalCode($country)]],
    )->passes();
}

it('normalizes a code before validation', function (string $input, string $expected) {
    expect(PostalCode::normalize($input))->toBe($expected);
})->with([
    'spaces around' => [' 07400 ', '07400'],
    'lower case' => ['sw1a 1aa', 'SW1A 1AA'],
]);

it('checks the format of the country', function (string $input, ?string $country, bool $valid) {
    expect(postalCodePasses($input, $country))->toBe($valid);
})->with([
    'ukraine' => ['07400', 'UA', true],
    'ukraine with spaces around' => [' 07400 ', 'UA', true],
    'ukraine too short' => ['0740', 'UA', false],
    'ukraine too long' => ['074000', 'UA', false],
    'ukraine with a letter' => ['07400a', 'UA', false],
    'poland' => ['00-950', 'PL', true],
    'great britain' => ['sw1a 1aa', 'GB', true],
    'starts with a hyphen' => ['-950', 'PL', false],
    'one character' => ['1', 'PL', false],
    'eleven characters' => ['12345678901', 'PL', false],
    'cyrillic letter' => ['А1234', 'PL', false],
    'country not known yet' => ['00-950', null, true],
]);

it('explains the ukrainian format', function () {
    app()->setLocale('uk');
    $validator = Validator::make(['code' => '0740'], ['code' => [new PostalCode('UA')]]);

    expect($validator->errors()->first('code'))->toBe('Поштовий індекс України — 5 цифр.');
});
