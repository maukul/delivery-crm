<?php

use Illuminate\Support\Facades\File;

/**
 * Directories of shared components, under `resources/js/components`.
 */
const SHOWCASE_DIRECTORIES = ['ui', 'form', 'shell', 'templates'];

/**
 * Components of one section that forms of other sections use.
 */
const SHOWCASE_SECTION_COMPONENTS = ['geo/QuickCreateSettlementDialog.vue'];

/**
 * @return array<string, list<string>>
 */
function showcase(): array
{
    return require base_path('tests/Support/Ui/showcase.php');
}

/**
 * Shared Vue components, relative to `resources/js/components`.
 *
 * @return list<string>
 */
function sharedComponents(): array
{
    $root = resource_path('js/components');

    return collect(SHOWCASE_DIRECTORIES)
        ->map(fn (string $directory): string => "{$root}/{$directory}")
        ->filter(fn (string $directory): bool => File::isDirectory($directory))
        ->flatMap(fn (string $directory): array => File::allFiles($directory))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'vue')
        ->map(fn (SplFileInfo $file): string => str_replace("{$root}/", '', $file->getPathname()))
        ->merge(array_filter(SHOWCASE_SECTION_COMPONENTS, fn (string $component): bool => File::exists("{$root}/{$component}")))
        ->sort()
        ->values()
        ->all();
}

/**
 * Components that have no entry in the showcase list.
 *
 * @param  list<string>  $components
 * @param  array<string, list<string>>  $showcase
 * @return list<string>
 */
function componentsMissingFromShowcase(array $components, array $showcase): array
{
    return array_values(array_diff($components, showcaseComponents($showcase)));
}

/**
 * Showcase entries that are whole screens rather than components.
 */
const SCREEN_PREFIX = 'screens/';

/**
 * The stories file of an entry, under `resources/js`: `ui/Button.vue` →
 * `components/ui/Button.stories.ts`, `screens/Home` → `stories/screens/Home.stories.ts`.
 */
function storiesFileOf(string $entry): string
{
    if (str_starts_with($entry, SCREEN_PREFIX)) {
        return "stories/{$entry}.stories.ts";
    }

    return 'components/'.preg_replace('~\.vue$~', '.stories.ts', $entry);
}

/**
 * Component entries of the showcase, without the screens.
 *
 * @param  array<string, list<string>>  $showcase
 * @return list<string>
 */
function showcaseComponents(array $showcase): array
{
    return array_values(array_filter(array_keys($showcase), fn (string $entry): bool => ! str_starts_with($entry, SCREEN_PREFIX)));
}

/**
 * Required states without a story, as `component: state`.
 *
 * @param  array<string, list<string>>  $showcase
 * @param  Closure(string): ?string  $readStories  contents of a stories file, or null when there is none
 * @return list<string>
 */
function statesMissingStories(array $showcase, Closure $readStories): array
{
    $missing = [];

    foreach ($showcase as $component => $states) {
        $stories = $readStories(storiesFileOf($component));

        if ($stories === null) {
            $missing[] = "{$component}: no ".storiesFileOf($component);

            continue;
        }

        preg_match_all('~^export\s+(?:const|let|function)\s+(\w+)~m', $stories, $exports);

        foreach (array_diff($states, $exports[1]) as $state) {
            $missing[] = "{$component}: {$state}";
        }
    }

    return $missing;
}

/**
 * @return Closure(string): ?string
 */
function storiesOnDisk(): Closure
{
    return function (string $stories): ?string {
        $path = resource_path("js/{$stories}");

        return File::exists($path) ? File::get($path) : null;
    };
}

it('lists every shared component in the showcase', function () {
    $missing = componentsMissingFromShowcase(sharedComponents(), showcase());

    expect($missing)->toBe([], "Components without showcase entries in tests/Support/Ui/showcase.php:\n".implode("\n", $missing));
});

it('lists only existing components', function () {
    $unknown = array_values(array_diff(showcaseComponents(showcase()), sharedComponents()));

    expect($unknown)->toBe([]);
});

it('lists every screen of the admin shell', function () {
    $screens = array_values(array_filter(array_keys(showcase()), fn (string $entry): bool => str_starts_with($entry, SCREEN_PREFIX)));

    expect($screens)->toEqualCanonicalizing(array_map(
        fn (string $screen): string => SCREEN_PREFIX.$screen,
        ['Shell', 'Home', 'Trash', 'Dialogs', 'Toasts', 'TranslationField', 'Errors'],
    ));
});

it('has a story for every state of every component', function () {
    $missing = statesMissingStories(showcase(), storiesOnDisk());

    expect($missing)->toBe([], "States without stories:\n".implode("\n", $missing));
});

it('names a component left out of the showcase', function () {
    expect(componentsMissingFromShowcase(['ui/Button.vue', 'form/TextInput.vue'], ['ui/Button.vue' => ['Default']]))
        ->toBe(['form/TextInput.vue']);
});

it('names states without a story', function () {
    $stories = [
        'components/ui/Button.stories.ts' => "export default meta;\n\nexport const Default: Story = {};\nexport const Disabled: Story = {};\nconst Hover = {};",
    ];

    $missing = statesMissingStories(
        ['ui/Button.vue' => ['Default', 'Hover', 'Disabled'], 'ui/Panel.vue' => ['Default'], 'screens/Home' => ['Wide']],
        fn (string $file): ?string => $stories[$file] ?? null,
    );

    expect($missing)->toBe([
        'ui/Button.vue: Hover',
        'ui/Panel.vue: no components/ui/Panel.stories.ts',
        'screens/Home: no stories/screens/Home.stories.ts',
    ]);
});
