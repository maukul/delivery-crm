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

        $builtAt = filemtime($manifest);
        $newest = $this->newestSource();

        if ($newest !== null && $newest['time'] > $builtAt) {
            $this->fail("The testing build is older than {$newest['path']}. ".$hint);
        }
    }

    /**
     * @return array{path: string, time: int}|null
     */
    private function newestSource(): ?array
    {
        $directories = array_values(array_filter(
            array_map(base_path(...), self::SOURCES),
            is_dir(...),
        ));

        if ($directories === []) {
            return null;
        }

        $newest = null;

        foreach (Finder::create()->files()->in($directories) as $file) {
            $time = $file->getMTime();

            if ($newest === null || $time > $newest['time']) {
                $newest = ['path' => str_replace(base_path().'/', '', $file->getPathname()), 'time' => $time];
            }
        }

        return $newest;
    }
}
