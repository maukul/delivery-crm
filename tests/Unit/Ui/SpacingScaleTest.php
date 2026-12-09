<?php

use Illuminate\Support\Facades\File;
use Tests\Support\DesignSystem\DesignTokens;
use Tests\Support\Ui\SpacingScanner;

/**
 * Steps of the spacing scale from the design token export.
 *
 * @return list<string>
 */
function spacingScale(): array
{
    return array_map('strval', array_keys(DesignTokens::load()->toArray()['space']));
}

/**
 * Vue files of the application.
 *
 * @return list<string> paths relative to the project root
 */
function vueFilesUsingSpacing(): array
{
    return collect(File::allFiles(resource_path('js')))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'vue')
        ->map(fn (SplFileInfo $file): string => str_replace(base_path().'/', '', $file->getPathname()))
        ->sort()
        ->values()
        ->all();
}

it('reads the spacing scale from the token export', function () {
    expect(spacingScale())->toContain('1', '4', 'half', '1-half')
        ->and(in_array('7', spacingScale(), true))->toBeFalse();
});

it('keeps spacing on the scale', function () {
    $findings = collect(vueFilesUsingSpacing())
        ->flatMap(fn (string $path): array => SpacingScanner::scan($path, (string) file_get_contents(base_path($path)), spacingScale()))
        ->map(fn (array $finding): string => "{$finding['file']}:{$finding['line']}: {$finding['match']}")
        ->values();

    expect($findings->all())->toBe([], "Spacing outside the scale:\n".$findings->implode("\n"));
});

it('finds spacing outside the scale', function (string $contents, string $match) {
    expect(SpacingScanner::scan('resources/js/components/ui/Example.vue', $contents, spacingScale()))
        ->toBe([['file' => 'resources/js/components/ui/Example.vue', 'line' => 1, 'match' => $match]]);
})->with([
    'padding' => ['<div class="flex p-7">', 'p-7'],
    'negative margin' => ['<div class="-mt-7">', '-mt-7'],
    'arbitrary gap' => ['<div class="gap-[13px]">', 'gap-[13px]'],
    'decimal step' => ['<div class="px-2.5">', 'px-2.5'],
    'axis gap' => ['<div class="gap-x-9">', 'gap-x-9'],
    'stack spacing' => ['<ul class="space-y-7">', 'space-y-7'],
    'offset' => ['<span class="top-7">', 'top-7'],
    'with a variant' => ['<div class="hover:md:pl-11">', 'pl-11'],
    'important' => ['<div class="mb-7!">', 'mb-7'],
    'in a class binding' => ["<div :class=\"{ 'ms-9': open }\">", 'ms-9'],
    'arbitrary function value' => ['<div class="p-(calc(1rem))">', 'p-(calc(1rem))'],
    'in a style block' => ['<style>.a { @apply pt-7; }</style>', 'pt-7'],
]);

it('reports the line of each finding', function () {
    $contents = "<template>\n  <div class=\"p-4\">\n    <span class=\"mt-7\" />\n  </div>\n</template>";

    expect(SpacingScanner::scan('Example.vue', $contents, spacingScale()))
        ->toBe([['file' => 'Example.vue', 'line' => 3, 'match' => 'mt-7']]);
});

it('accepts spacing on the scale and other utilities', function (string $contents) {
    expect(SpacingScanner::scan('Example.vue', $contents, spacingScale()))->toBe([]);
})->with([
    'scale step' => ['<div class="p-4">'],
    'negative scale step' => ['<div class="-mt-1">'],
    'named steps' => ['<div class="gap-half px-1-half">'],
    'zero and pixel' => ['<div class="m-0 px-px inset-0">'],
    'width' => ['<div class="w-full">'],
    'token variable' => ['<aside class="w-(--layout-sidebar) ps-(--layout-sidebar)">'],
    'auto margin' => ['<div class="mx-auto">'],
    'fraction offset' => ['<div class="left-1/2 top-full">'],
    'size and height' => ['<div class="size-7 h-9 min-w-11">'],
    'border width' => ['<div class="border-t-2">'],
    'variant name' => ['<div class="data-[state=open]:p-2">'],
    'plain css' => ['<style>.a { top: 7px; margin-left: 13px; }</style>'],
]);
