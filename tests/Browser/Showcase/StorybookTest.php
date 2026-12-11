<?php

use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Support\Browser\BrowserAssertions;
use Tests\Support\DesignSystem\DesignTokens;

beforeEach(function () {
    $this->ensureFreshShowcase();
});

/**
 * The theme and the language of the document the story is shown in.
 *
 * @return array{theme: string, lang: string}
 */
function storyDocument(AwaitableWebpage|PendingAwaitablePage $page): array
{
    return [
        'theme' => (string) $page->script('document.documentElement.dataset.theme ?? ""'),
        'lang' => (string) $page->script('document.documentElement.lang'),
    ];
}

/**
 * A story of the static showcase build with the given toolbar globals.
 */
function storyUrl(string $id, string $globals = ''): string
{
    return route('test.storybook', ['path' => 'iframe.html'], false)."?id={$id}&viewMode=story&globals={$globals}";
}

it('shows a story in the dark theme and in English when the toolbar asks for them', function () {
    $page = visit(storyUrl('screens-errors--not-found', 'theme:dark;locale:en'));

    $page->assertSee('Page not found')
        ->assertSee('Go to home')
        ->assertDontSee('Сторінку не знайдено');

    expect(storyDocument($page))->toBe(['theme' => 'dark', 'lang' => 'en']);

    $pageColor = strtolower(trim((string) $page->script('getComputedStyle(document.documentElement).getPropertyValue("--color-page")')));

    expect($pageColor)->toBe(strtolower(DesignTokens::load()->color('page', 'dark')));

    BrowserAssertions::assertConsoleClean($page);
});

it('shows a story in the light theme and in Ukrainian by default', function () {
    $page = visit(storyUrl('screens-errors--not-found'))->assertSee('Сторінку не знайдено');

    expect(storyDocument($page))->toBe(['theme' => 'light', 'lang' => 'uk']);
});

it('ends the shell screen breadcrumbs with the active menu item once', function () {
    $page = visit(storyUrl('screens-shell--expanded', 'locale:en'))
        ->assertSee('Cities and urban-type settlements');

    // The full trail; a collapsed copy for narrow widths follows it.
    $trail = $page->script(<<<'JS'
        [...document.querySelectorAll('nav[aria-label="Breadcrumbs"] ol:first-of-type > li')].map((item) => item.firstElementChild.textContent.trim()).filter((text) => text !== '')
        JS);

    expect($trail)->toBe(['Home', 'Delivery and customs clearance dictionaries', 'Settlements and delivery addresses', 'Cities and urban-type settlements']);
});
