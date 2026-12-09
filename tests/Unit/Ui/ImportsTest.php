<?php

use Illuminate\Support\Facades\File;

/**
 * Packages that only the shared components may use: interactive primitives, tables and icons.
 */
const WRAPPED_PACKAGES = '~^(?:reka-ui(?:/.*)?|@tanstack/.+|@lucide/.+)$~';

/**
 * The only module that may import the icon set.
 */
const ICON_REGISTRY = 'resources/js/components/ui/icons.ts';

/**
 * Icon sets other than the one the design system uses.
 */
const OTHER_ICON_SETS = '~^(?:lucide|lucide-vue|lucide-vue-next|@heroicons/.+|@fortawesome/.+|@iconify/.+|@iconify-json/.+)$~';

/**
 * Modules imported by a script, with the line of each import.
 *
 * @return list<array{line: int, module: string}>
 */
function importedModules(string $contents): array
{
    preg_match_all(
        '~(?:\bfrom\s*|\bimport\s*\(?\s*)([\'"])(?<module>[^\'"]+)\1~',
        $contents,
        $matches,
        PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
    );

    return array_map(
        fn (array $match): array => [
            'line' => substr_count($contents, "\n", 0, $match['module'][1]) + 1,
            'module' => $match['module'][0],
        ],
        $matches,
    );
}

/**
 * Imports of `$path` whose module matches `$pattern`, as `path:line: module`.
 *
 * @return list<string>
 */
function importsMatching(string $path, string $contents, string $pattern): array
{
    return collect(importedModules($contents))
        ->filter(fn (array $import): bool => preg_match($pattern, $import['module']) === 1)
        ->map(fn (array $import): string => "{$path}:{$import['line']}: {$import['module']}")
        ->values()
        ->all();
}

/**
 * Scripts and Vue files under a directory of `resources/js`.
 *
 * @return list<string> paths relative to the project root
 */
function scriptFiles(string $directory = ''): array
{
    $root = resource_path(trim("js/{$directory}", '/'));

    if (! File::isDirectory($root)) {
        return [];
    }

    return collect(File::allFiles($root))
        ->filter(fn (SplFileInfo $file): bool => in_array($file->getExtension(), ['vue', 'ts'], true))
        ->map(fn (SplFileInfo $file): string => str_replace(base_path().'/', '', $file->getPathname()))
        ->sort()
        ->values()
        ->all();
}

it('scans pages and every script', function () {
    expect(scriptFiles('pages'))->toContain('resources/js/pages/Admin/Home.vue')
        ->and(scriptFiles())->toContain('resources/js/app.ts', 'resources/js/pages/Admin/Home.vue');
});

it('keeps primitives, tables and icons out of pages', function () {
    $findings = collect(scriptFiles('pages'))
        ->flatMap(fn (string $path): array => importsMatching($path, (string) file_get_contents(base_path($path)), WRAPPED_PACKAGES));

    expect($findings->all())->toBe([], "Pages that import primitives directly:\n".$findings->implode("\n"));
});

it('imports the icon set only in the icon registry', function () {
    $findings = collect(scriptFiles())
        ->reject(fn (string $path): bool => $path === ICON_REGISTRY)
        ->flatMap(fn (string $path): array => importsMatching($path, (string) file_get_contents(base_path($path)), '~^@lucide/~'));

    expect($findings->all())->toBe([], "Icons imported outside the registry:\n".$findings->implode("\n"));
});

it('installs a single icon set', function () {
    $package = json_decode((string) file_get_contents(base_path('package.json')), true, flags: JSON_THROW_ON_ERROR);

    $packages = array_keys([
        ...$package['dependencies'] ?? [],
        ...$package['devDependencies'] ?? [],
        ...$package['optionalDependencies'] ?? [],
    ]);

    expect($packages)->toContain('@lucide/vue')
        ->and(preg_grep(OTHER_ICON_SETS, $packages))->toBe([]);
});

it('finds a primitive imported by a page', function (string $contents, string $finding) {
    expect(importsMatching('resources/js/pages/Admin/Example.vue', $contents, WRAPPED_PACKAGES))->toBe([$finding]);
})->with([
    'reka ui' => ["<script setup lang=\"ts\">\nimport { Dialog } from 'reka-ui';\n</script>", 'resources/js/pages/Admin/Example.vue:2: reka-ui'],
    'reka ui entry' => ['import { DialogRoot } from "reka-ui/dialog";', 'resources/js/pages/Admin/Example.vue:1: reka-ui/dialog'],
    'table' => ["import {\n    useVueTable,\n} from '@tanstack/vue-table';", 'resources/js/pages/Admin/Example.vue:3: @tanstack/vue-table'],
    'icon' => ["import { Trash } from '@lucide/vue';", 'resources/js/pages/Admin/Example.vue:1: @lucide/vue'],
    'lazy import' => ["const dialog = () => import('reka-ui');", 'resources/js/pages/Admin/Example.vue:1: reka-ui'],
    're-export' => ["export { Dialog } from 'reka-ui';", 'resources/js/pages/Admin/Example.vue:1: reka-ui'],
]);

it('accepts imports of shared components', function () {
    $contents = "import Button from '@/components/ui/Button.vue';\nimport { router } from '@inertiajs/vue3';\nimport type { RekaLike } from '@/types';";

    expect(importsMatching('resources/js/pages/Admin/Example.vue', $contents, WRAPPED_PACKAGES))->toBe([]);
});
