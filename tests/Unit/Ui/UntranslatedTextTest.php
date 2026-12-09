<?php

use Illuminate\Support\Facades\File;
use Tests\Support\Ui\UntranslatedTextScanner;

/**
 * Vue components and pages of the admin interface.
 *
 * @return list<string> paths relative to the project root
 */
function adminVueFiles(): array
{
    return collect(['components', 'pages'])
        ->map(fn (string $directory): string => resource_path("js/{$directory}"))
        ->filter(fn (string $directory): bool => File::isDirectory($directory))
        ->flatMap(fn (string $directory): array => File::allFiles($directory))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'vue')
        ->map(fn (SplFileInfo $file): string => str_replace(base_path().'/', '', $file->getPathname()))
        ->sort()
        ->values()
        ->all();
}

it('scans admin components and pages', function () {
    expect(adminVueFiles())->toContain('resources/js/pages/Admin/Home.vue');
});

it('keeps interface text in translations', function () {
    $findings = collect(adminVueFiles())
        ->flatMap(fn (string $path): array => UntranslatedTextScanner::scan($path, (string) file_get_contents(base_path($path))))
        ->map(fn (array $finding): string => "{$finding['file']}:{$finding['line']}: {$finding['match']}")
        ->values();

    expect($findings->all())->toBe([], "Interface text outside translations:\n".$findings->implode("\n"));
});

it('finds interface text outside translations', function (string $template, string $match) {
    expect(UntranslatedTextScanner::scan('resources/js/pages/Example.vue', "<template>\n{$template}\n</template>"))
        ->toBe([['file' => 'resources/js/pages/Example.vue', 'line' => 2, 'match' => $match]]);
})->with([
    'element text' => ['<button>Зберегти</button>', 'Зберегти'],
    'text next to an interpolation' => ['<p>Версія {{ version }}</p>', 'Версія'],
    'accessible name' => ['<button aria-label="Закрити"><Icon name="close" /></button>', 'aria-label="Закрити"'],
    'tooltip' => ['<span title="Delete"></span>', 'title="Delete"'],
    'placeholder' => ["<input placeholder='Search'>", 'placeholder="Search"'],
    'alternative text' => ['<img src="logo.svg" alt="Logo">', 'alt="Logo"'],
    'component label' => ['<FormField label="Назва" />', 'label="Назва"'],
    'text after a comparison in a binding' => ['<p v-if="count > 0">Записи</p>', 'Записи'],
]);

it('reports the file and line of each finding', function () {
    $contents = "<script setup lang=\"ts\">\nconst label = 'Not a template';\n</script>\n\n<template>\n    <header>\n        <h1>{{ title }}</h1>\n        <button aria-label=\"Закрити\">\n            Зберегти\n        </button>\n    </header>\n</template>\n";

    expect(UntranslatedTextScanner::scan('resources/js/components/ui/Example.vue', $contents))->toBe([
        ['file' => 'resources/js/components/ui/Example.vue', 'line' => 8, 'match' => 'aria-label="Закрити"'],
        ['file' => 'resources/js/components/ui/Example.vue', 'line' => 9, 'match' => 'Зберегти'],
    ]);
});

it('accepts translated, bound and non-verbal text', function (string $template) {
    expect(UntranslatedTextScanner::scan('example.vue', "<template>\n{$template}\n</template>"))->toBe([]);
})->with([
    'interpolated translation' => ["<button>{{ t('ui.common.save') }}</button>"],
    'bound accessible name' => ["<button :aria-label=\"t('ui.common.close')\" />"],
    'bound with v-bind' => ['<input v-bind:placeholder="placeholder">'],
    'language names from translations' => ['<li v-for="locale in locales" :key="locale">{{ t(`ui.locales.${locale}`) }}</li>'],
    'dash' => ['<td>—</td>'],
    'number' => ['<td>42</td>'],
    'number with separators' => ['<td>1 000,5</td>'],
    'language code' => ['<span>uk</span>'],
    'upper case language code' => ['<abbr title="EN">EN</abbr>'],
    'character reference' => ['<span>&times;</span>'],
    'comment' => ['<!-- Зберегти -->'],
    'class with letters' => ['<div class="flex gap-2" data-action="restore" />'],
    'empty accessible name' => ['<span aria-label="" />'],
    'nested template' => ['<template #header><h2>{{ title }}</h2></template>'],
]);

it('ignores files without a template', function () {
    expect(UntranslatedTextScanner::scan('example.vue', "<script setup lang=\"ts\">\nconst text = 'Зберегти';\n</script>"))->toBe([]);
});
