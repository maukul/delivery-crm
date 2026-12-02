<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

/**
 * Collect dotted translation keys of every locale file, prefixed by file name.
 *
 * @return list<string>
 */
function translationKeys(string $locale): array
{
    $keys = [];

    foreach (File::allFiles(lang_path($locale)) as $file) {
        $group = str_replace(['/', '.php'], ['.', ''], $file->getRelativePathname());

        foreach (array_keys(Arr::dot(require $file->getPathname())) as $key) {
            $keys[] = "{$group}.{$key}";
        }
    }

    $json = json_decode((string) file_get_contents(lang_path("{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);

    foreach (array_keys($json) as $key) {
        $keys[] = "json:{$key}";
    }

    sort($keys);

    return $keys;
}

it('has the same interface translation keys in every locale', function (string $locale) {
    expect(translationKeys($locale))->toBe(translationKeys('uk'));
})->with(['ru', 'en']);

it('ships translations for every configured locale', function () {
    expect(config('app.locales'))->toBe(['uk', 'ru', 'en']);

    foreach (config('app.locales') as $locale) {
        expect(lang_path($locale))->toBeDirectory()
            ->and(lang_path("{$locale}.json"))->toBeFile();
    }
});
