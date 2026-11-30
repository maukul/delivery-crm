<?php

it('keeps config version in sync with the version file', function () {
    $fileVersion = trim((string) file_get_contents(base_path('version.txt')));

    expect($fileVersion)->toMatch('/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/')
        ->and(config('app.version'))->toBe($fileVersion);
});
