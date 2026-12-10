<?php

namespace Tests;

use Illuminate\Support\Facades\Vite;
use Symfony\Component\Finder\Finder;
use Tests\Support\Browser\BrowserHelpers;

/**
 * Base for tests that drive a real browser against the testing build.
 */
abstract class BrowserTestCase extends TestCase
{
    use BrowserHelpers;

    public const string BUILD_DIRECTORY = 'build-testing';

    /**
     * Sources that end up in the testing build.
     *
     * @var list<string>
     */
    private const array SOURCES = [
        'resources/js',
        'resources/css',
        'lang/ui',
        'tests/Fixtures/js',
    ];

    /**
     * Sources that end up in the static showcase build, and the lock file of the packages
     * that build it.
     *
     * @var list<string>
     */
    private const array SHOWCASE_SOURCES = [
        'resources/js',
        'resources/css',
        'lang/ui',
        '.storybook',
        'package-lock.json',
    ];

    protected bool $fakeVite = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureFreshBuild();

        Vite::useBuildDirectory(self::BUILD_DIRECTORY);

        config(['app.first_frame_probe' => true]);
    }

    protected function tearDown(): void
    {
        app()->setLocale(config('app.locale'));

        parent::tearDown();
    }

    /**
     * Stop early when the browser would load missing or outdated assets.
     */
    private function ensureFreshBuild(): void
    {
        $hint = 'Run `npm run build:testing` before browser tests.';

        if (is_file(public_path('hot'))) {
            $this->fail('public/hot exists, so pages would load the dev server instead of the testing build. Stop `npm run dev` and remove public/hot. '.$hint);
        }

        $manifest = public_path(self::BUILD_DIRECTORY.'/manifest.json');

        if (! is_file($manifest)) {
            $this->fail('The testing build is missing. '.$hint);
        }

        $newest = $this->newestSource(self::SOURCES);

        if ($newest !== null && $newest['time'] > filemtime($manifest)) {
            $this->fail("The testing build is older than {$newest['path']}. ".$hint);
        }
    }

    /**
     * Stop early when the static showcase build is missing or older than its stories.
     */
    protected function ensureFreshShowcase(): void
    {
        $hint = 'Run `npm run storybook:build` before showcase browser tests.';
        $index = base_path('storybook-static/index.json');

        if (! is_file($index)) {
            $this->fail('The showcase build is missing. '.$hint);
        }

        $newest = $this->newestSource(self::SHOWCASE_SOURCES);

        if ($newest !== null && $newest['time'] > filemtime($index)) {
            $this->fail("The showcase build is older than {$newest['path']}. ".$hint);
        }
    }

    /**
     * @param  list<string>  $sources  directories and files, relative to the project
     * @return array{path: string, time: int}|null
     */
    private function newestSource(array $sources): ?array
    {
        $paths = array_map(base_path(...), $sources);
        $directories = array_values(array_filter($paths, is_dir(...)));
        $files = array_values(array_filter($paths, is_file(...)));

        if ($directories !== []) {
            foreach (Finder::create()->files()->in($directories) as $file) {
                $files[] = $file->getPathname();
            }
        }

        $newest = null;

        foreach ($files as $file) {
            $time = (int) filemtime($file);

            if ($newest === null || $time > $newest['time']) {
                $newest = ['path' => str_replace(base_path().'/', '', $file), 'time' => $time];
            }
        }

        return $newest;
    }
}
