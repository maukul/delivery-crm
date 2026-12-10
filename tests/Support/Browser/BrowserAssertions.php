<?php

namespace Tests\Support\Browser;

use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;

final class BrowserAssertions
{
    /**
     * Assert that the page logged nothing and threw nothing, apart from
     * messages that contain one of the allowed fragments.
     *
     * @param  list<string>  $allow
     */
    public static function assertConsoleClean(AwaitableWebpage|PendingAwaitablePage $page, array $allow = []): void
    {
        $browserPage = $page->page();

        $messages = collect([...$browserPage->consoleLogs(), ...$browserPage->javaScriptErrors()])
            ->pluck('message')
            ->reject(fn (string $message): bool => collect($allow)->contains(
                fn (string $fragment): bool => str_contains($message, $fragment),
            ))
            ->values()
            ->all();

        expect($messages)->toBe([], 'Unexpected console output: '.implode(' | ', $messages));
    }

    /**
     * Wait until the JavaScript expression is true on the page, such as a
     * list that a search updates after a pause.
     */
    public static function waitUntil(AwaitableWebpage|PendingAwaitablePage $page, string $expression): void
    {
        $page->page()->waitForFunction("() => {$expression}");
    }
}
