<?php

namespace Tests;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\FixtureMenuServiceProvider;

abstract class TestCase extends BaseTestCase
{
    /**
     * Replace Vite assets with empty tags. Browser tests load the real build.
     */
    protected bool $fakeVite = true;

    /**
     * Boot the application and point the migrator at the fixture migrations.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $app->afterResolving('migrator', function (Migrator $migrator): void {
            $migrator->path(__DIR__.'/Fixtures/database/migrations');
        });

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->fakeVite) {
            $this->withoutVite();
        }

        $this->registerFixtureRoutes();

        $this->app->register(FixtureMenuServiceProvider::class);

        config()->push('inertia.pages.paths', __DIR__.'/Fixtures/js/pages');
    }

    /**
     * Load the routes that exist only for tests into the web group.
     */
    private function registerFixtureRoutes(): void
    {
        $files = glob(__DIR__.'/Fixtures/routes/*.php') ?: [];

        foreach ($files as $file) {
            Route::middleware('web')->group($file);
        }

        Route::getRoutes()->refreshNameLookups();
    }
}
