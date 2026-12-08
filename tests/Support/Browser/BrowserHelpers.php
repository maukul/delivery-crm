<?php

namespace Tests\Support\Browser;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;

/**
 * Helpers for browser tests: CSRF checks, a broken XSRF cookie, a lost
 * network and a count of the requests that change data.
 */
trait BrowserHelpers
{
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
