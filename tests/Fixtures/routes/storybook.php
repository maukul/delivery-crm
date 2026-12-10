<?php

use Illuminate\Support\Facades\Route;
use Symfony\Component\Mime\MimeTypes;

/**
 * The static showcase build, served for browser tests only.
 *
 * The content type comes from the extension: guessed from the contents, some scripts pass for
 * other languages, and the browser refuses to run them as modules.
 */
Route::get('__storybook/{path}', function (string $path) {
    $root = realpath(base_path('storybook-static'));
    $file = $root === false ? false : realpath("{$root}/{$path}");

    abort_if($file === false || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file), 404);

    $type = MimeTypes::getDefault()->getMimeTypes(pathinfo($file, PATHINFO_EXTENSION))[0] ?? 'application/octet-stream';

    return response()->file($file, ['Content-Type' => $type]);
})->where('path', '.*')->name('test.storybook');
