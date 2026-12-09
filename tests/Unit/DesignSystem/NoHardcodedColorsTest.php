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

/**
 * Colour tokens set or reset outside the design system stylesheet, as `path:line: token`.
 *
 * A token counts as set in a declaration (`--color-x: …`, `'--color-x': …`, `--color-*: initial`) and in
 * `style.setProperty('--color-x', …)`; ternaries such as `danger ? '--color-danger' : …` and comments do not count.
 *
 * @return list<string>
 */
function colorTokenOverrides(string $path, string $contents): array
{
    $source = (string) preg_replace_callback(
        '~/\*.*?\*/|<!--.*?-->|(?<![:/\w\'"`])//[^\n]*~s',
        fn (array $comment): string => (string) preg_replace('/[^\n]/', ' ', $comment[0]),
        $contents,
    );

    preg_match_all(
        '~(?<ternary>\?\s*)?(?<![\w-])([\'"]?)(?<declared>--color-(?:[\w-]+|\*))\2\s*:|\bsetProperty\(\s*[\'"](?<set>--color-[\w-]+)~',
        $source,
        $matches,
        PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
    );

    $overrides = [];

    foreach ($matches as $match) {
        if (($match['ternary'][1] ?? -1) >= 0 && $match['ternary'][0] !== '') {
            continue;
        }

        [$token, $offset] = ($match['set'][1] ?? -1) >= 0 ? $match['set'] : $match['declared'];

        $overrides[] = $path.':'.(substr_count($source, "\n", 0, $offset) + 1).': '.$token;
    }

    return $overrides;
}

it('leaves colour tokens to the design system stylesheet', function () {
    $overrides = collect(filesUsingDesignTokens())
        ->flatMap(fn (string $path): array => colorTokenOverrides($path, (string) file_get_contents(base_path($path))))
        ->values();

    expect($overrides->all())->toBe([], "Colour tokens set outside the design system stylesheet:\n".$overrides->implode("\n"));
});

it('finds colour tokens set outside the stylesheet', function (string $path, string $contents, string $finding) {
    expect(colorTokenOverrides($path, $contents))->toBe([$finding]);
})->with([
    'declaration' => ['resources/css/app.css', ':root { --color-primary: red; }', 'resources/css/app.css:1: --color-primary'],
    'reset of every colour' => ['resources/css/app.css', "@theme {\n  --color-*: initial;\n}", 'resources/css/app.css:2: --color-*'],
    'quoted key in a script' => ['resources/js/app.ts', "const vars = { '--color-page': value };", 'resources/js/app.ts:1: --color-page'],
    'property set from a script' => ['resources/js/app.ts', "document.documentElement.style.setProperty('--color-primary', value);", 'resources/js/app.ts:1: --color-primary'],
]);

it('accepts colour token names that are not set', function (string $contents) {
    expect(colorTokenOverrides('resources/js/app.ts', $contents))->toBe([]);
})->with([
    'ternary' => ["const token = danger ? '--color-danger' : '--color-text';"],
    'script comment' => ["// --color-x: deprecated\nconst a = 1;"],
    'block comment' => ['/* --color-x: red */'],
    'token read' => ["const page = getComputedStyle(root).getPropertyValue('--color-page');"],
    'variable reference' => ['a { color: var(--color-text); }'],
]);
