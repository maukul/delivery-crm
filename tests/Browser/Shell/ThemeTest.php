<?php

use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Pest\Browser\Enums\ColorScheme;
use Tests\Support\Browser\BrowserAssertions;
use Tests\Support\DesignSystem\DesignTokens;

/**
 * The page colour the browser computes now.
 */
function pageColor(AwaitableWebpage|PendingAwaitablePage $page): string
{
    return normalizeHex((string) $page->script('getComputedStyle(document.documentElement).getPropertyValue("--color-page")'));
}

function tokenColor(string $name, string $theme): string
{
    return normalizeHex(DesignTokens::load()->color($name, $theme));
}

/**
 * Write a hex colour in full and lower case: the browser keeps the short form as written.
 */
function normalizeHex(string $color): string
{
    $color = strtolower(trim($color));

    if (preg_match('/^#([0-9a-f]{3,4})$/', $color, $short) === 1) {
        return '#'.implode('', array_map(fn (string $digit): string => $digit.$digit, str_split($short[1])));
    }

    return $color;
}

function chooseTheme(AwaitableWebpage|PendingAwaitablePage $page, string $choice): void
{
    $page->click('#theme-switcher')
        ->click("[data-theme-choice=\"{$choice}\"]");
}

it('follows the system theme and its change without a reload', function () {
    $page = visit('/admin')->inDarkMode();

    expect(pageColor($page))->toBe(tokenColor('page', 'dark'));

    $this->setSystemTheme($page, ColorScheme::LIGHT);

    expect(pageColor($page))->toBe(tokenColor('page', 'light'));

    BrowserAssertions::assertConsoleClean($page);
});

it('offers three themes and keeps a manual choice on other pages and visits', function () {
    $page = visit('/admin')->inDarkMode();

    $page->click('#theme-switcher')
        ->assertSee('Світла')
        ->assertSee('Темна')
        ->assertAttribute('[data-theme-choice="system"]', 'aria-checked', 'true')
        ->assertAttribute('[data-theme-choice="light"]', 'aria-checked', 'false')
        ->click('[data-theme-choice="light"]');

    expect(pageColor($page))->toBe(tokenColor('page', 'light'));

    $page->click('#main-menu a[href="/admin/countries"]')
        ->assertSeeIn('#content h1', 'Тестові записи');

    expect(pageColor($page))->toBe(tokenColor('page', 'light'));

    $page->navigate('/admin')->assertSee('Розділи — у меню');

    expect(pageColor($page))->toBe(tokenColor('page', 'light'));

    chooseTheme($page, 'system');

    expect(pageColor($page))->toBe(tokenColor('page', 'dark'))
        ->and($page->script('localStorage.getItem("dcrm.theme")'))->toBeNull();

    BrowserAssertions::assertConsoleClean($page);
});

it('treats an unknown saved theme as the system theme', function () {
    $page = visit('/admin')->inDarkMode();

    $page->script('localStorage.setItem("dcrm.theme", "purple")');
    $page->navigate('/admin')->assertSee('Розділи — у меню');

    expect(pageColor($page))->toBe(tokenColor('page', 'dark'));

    $page->click('#theme-switcher')
        ->assertAttribute('[data-theme-choice="system"]', 'aria-checked', 'true');
});

it('paints the first frame in the chosen theme', function () {
    $page = visit('/admin')->inLightMode();

    chooseTheme($page, 'dark');

    $page->navigate('/admin')->assertSee('Розділи — у меню');

    expect(normalizeHex((string) $page->script('window.__firstFrame')))->toBe(tokenColor('page', 'dark'));
});

it('computes every colour token of the dark theme, chosen by hand or by the system', function () {
    $tokens = DesignTokens::load();
    $expected = collect($tokens->colorNames())
        ->mapWithKeys(fn (string $name): array => [$name => normalizeHex($tokens->color($name, 'dark'))])
        ->all();

    $read = <<<'JS'
        ((names) => Object.fromEntries(names.map((name) => [
            name,
            getComputedStyle(document.documentElement).getPropertyValue(`--color-${name}`).trim().toLowerCase(),
        ])))
        JS;
    $names = json_encode(array_keys($expected));

    $manual = visit('/admin')->inLightMode();
    chooseTheme($manual, 'dark');

    $system = visit('/admin')->inDarkMode();

    $computed = fn ($page): array => array_map(normalizeHex(...), $page->script("{$read}({$names})"));

    expect($computed($manual))->toBe($expected)
        ->and($computed($system))->toBe($expected);
});
