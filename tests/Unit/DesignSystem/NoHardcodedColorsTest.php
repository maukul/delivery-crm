<?php

use Illuminate\Support\Facades\File;
use Tests\Support\DesignSystem\HardcodedColorScanner;

/**
 * Findings that are allowed on purpose, as `file:line: match` => reason.
 *
 * @var array<string, string>
 */
const ALLOWED_HARDCODED_COLORS = [];

/**
 * Styles, scripts and templates that must use design tokens for colours.
 *
 * @return list<string> paths relative to the project root
 */
function filesUsingDesignTokens(): array
{
    $files = [
        ...collect(File::allFiles(resource_path('css')))->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'css'),
        ...collect(File::allFiles(resource_path('js')))->filter(fn (SplFileInfo $file): bool => in_array($file->getExtension(), ['vue', 'ts'], true)),
        ...collect(File::allFiles(resource_path('views')))->filter(fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.blade.php')),
    ];

    return collect($files)
        ->map(fn (SplFileInfo $file): string => str_replace(base_path().'/', '', $file->getPathname()))
        ->reject(fn (string $path): bool => $path === 'resources/css/design-system/theme.css')
        ->sort()
        ->values()
        ->all();
}

it('scans styles, scripts and templates', function () {
    expect(filesUsingDesignTokens())
        ->toContain('resources/css/app.css', 'resources/js/app.ts', 'resources/views/app.blade.php')
        ->not->toContain('resources/css/design-system/theme.css');
});

it('uses design tokens instead of colours written directly', function () {
    $findings = collect(filesUsingDesignTokens())
        ->flatMap(fn (string $path): array => HardcodedColorScanner::scan($path, (string) file_get_contents(base_path($path))))
        ->map(fn (array $finding): string => "{$finding['file']}:{$finding['line']}: {$finding['match']}")
        ->reject(fn (string $finding): bool => array_key_exists($finding, ALLOWED_HARDCODED_COLORS))
        ->values();

    expect($findings->all())->toBe([], "Colours outside design tokens:\n".$findings->implode("\n"));
});
