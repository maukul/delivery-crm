<?php

namespace Tests\Support\Browser;

use App\Support\Admin\PermissionChecker;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Pest\Browser\Enums\ColorScheme;
use Pest\Browser\Playwright\Client;
use ReflectionProperty;
use Tests\Support\Admin\FakePermissions;

/**
 * Helpers for browser tests: permissions, CSRF checks, a broken XSRF cookie,
 * a lost network and a count of the requests that change data.
 */
trait BrowserHelpers
{
    /**
     * Let the staff member hold only these permissions.
     *
     * @param  list<string>  $permissions
     */
    protected function actingWithPermissions(array $permissions): static
    {
        $this->app->instance(PermissionChecker::class, new FakePermissions($permissions));

        return $this;
    }

    /**
     * Check the CSRF token as a real deployment does.
     *
     * Laravel skips the check in unit tests and for requests marked
     * `Sec-Fetch-Site: same-origin`, which every current browser sends, so
     * this also strips the fetch metadata to act like a browser without it.
     */
    protected function withCsrf(): static
    {
        $this->app['env'] = 'local';

        $this->globalKernel()->prependMiddleware(StripFetchMetadata::class);

        return $this;
    }

    /**
     * Replace the XSRF cookie in the browser with a value the server rejects.
     */
    protected function expireXsrfCookie(AwaitableWebpage|PendingAwaitablePage $page): void
    {
        $page->script("document.cookie = 'XSRF-TOKEN=expired; path=/'");
    }

    /**
     * Cut the browser off from the network.
     */
    protected function goOffline(AwaitableWebpage|PendingAwaitablePage $page): void
    {
        $page->offline();
    }

    /**
     * Reconnect the browser to the network.
     */
    protected function goOnline(AwaitableWebpage|PendingAwaitablePage $page): void
    {
        $page->online();
    }

    /**
     * Switch the operating system theme the open page sees, without reloading it.
     *
     * The browser plugin sets the colour scheme only when a page opens, so this
     * sends the protocol message for a media change to the page directly.
     */
    protected function setSystemTheme(AwaitableWebpage|PendingAwaitablePage $page, ColorScheme $scheme): void
    {
        $playwrightPage = $page->page();
        $guid = (new ReflectionProperty($playwrightPage, 'guid'))->getValue($playwrightPage);

        iterator_to_array(Client::instance()->execute($guid, 'emulateMedia', ['colorScheme' => $scheme->value]));
    }

    /**
     * Start counting the requests that change data.
     */
    protected function countRequests(): static
    {
        $this->globalKernel()->prependMiddleware(CountRequests::class);

        return $this;
    }

    /**
     * How many requests with this method reached this path since counting started.
     */
    protected function requestCount(string $method, string $path): int
    {
        return CountRequests::count($method, $path);
    }

    private function globalKernel(): HttpKernel
    {
        $kernel = $this->app->make(Kernel::class);

        assert($kernel instanceof HttpKernel);

        return $kernel;
    }
}
