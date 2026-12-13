<?php

use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Fixtures\FixtureMenuServiceProvider;
use Tests\Support\Browser\BrowserAssertions;

const MENU = 'nav[aria-label="Головне меню"]';

const TOGGLE = '[aria-controls="main-menu"]';

function focusedText(AwaitableWebpage|PendingAwaitablePage $page): string
{
    return trim((string) $page->script('document.activeElement?.textContent ?? ""'));
}

it('moves focus to the title of the page opened from the menu', function () {
    $page = visit('/admin');

    $page->click(MENU.' a:has-text("Тестові записи")')
        ->assertSeeIn('#content h1', 'Тестові записи')
        ->assertFocused('#content h1')
        ->assertAttribute(MENU.' a:has-text("Тестові записи")', 'aria-current', 'page');

    BrowserAssertions::assertConsoleClean($page);
});

it('keeps the menu scroll and shows the progress bar while the next page loads', function () {
    config(['fixtures.long_menu' => true, 'fixtures.slow_pages' => true]);

    $page = visit('/admin')->resize(1280, 768);

    $scrollTop = $page->script(<<<'JS'
        (() => {
            const menu = document.querySelector('nav[aria-label="Головне меню"]');
            menu.scrollTop = menu.scrollHeight;

            window.__sawProgress = false;
            new MutationObserver(() => {
                window.__sawProgress ||= document.querySelector('[role="progressbar"]') !== null;
            }).observe(document.body, { childList: true, subtree: true });

            return menu.scrollTop;
        })()
        JS);

    expect($scrollTop)->toBeGreaterThan(0);

    $page->click(MENU.' a:has-text("Пункт '.FixtureMenuServiceProvider::LONG_MENU_SIZE.'")')
        ->assertSee('Long menu item '.FixtureMenuServiceProvider::LONG_MENU_SIZE);

    expect($page->script('window.__sawProgress'))->toBeTrue()
        ->and($page->script('document.querySelector(\'nav[aria-label="Головне меню"]\').scrollTop'))->toBe($scrollTop);

    BrowserAssertions::assertConsoleClean($page);
});

it('scrolls a long menu apart from the content', function () {
    config(['fixtures.long_menu' => true]);

    $page = visit('/admin')->resize(1280, 768);

    $scrolled = $page->script(<<<'JS'
        (() => {
            const menu = document.querySelector('nav[aria-label="Головне меню"]');
            const overflows = menu.scrollHeight > menu.clientHeight;
            menu.scrollTop = 400;

            return {
                overflows,
                menu: menu.scrollTop,
                content: document.querySelector('#content').parentElement.scrollTop,
                window: window.scrollY,
            };
        })()
        JS);

    expect($scrolled)->toBe(['overflows' => true, 'menu' => 400, 'content' => 0, 'window' => 0]);
});

it('lets the keyboard walk the menu and open a group', function () {
    $page = visit('/admin');

    $page->assertAttribute(MENU.' a:has-text("Головна")', 'aria-current', 'page')
        ->keys('#theme-switcher', 'Tab');

    $order = [focusedText($page)];

    foreach (range(1, 7) as $step) {
        $page->keys(':focus', 'Tab');
        $order[] = focusedText($page);

        expect($page->script('document.activeElement.matches(":focus-visible")'))->toBeTrue();
    }

    expect($order)->toBe(['Головна', 'Послуги', 'Типи доставки', 'Типи вантажу', 'Валюти', 'Тестові записи', 'Регіони', 'Місця']);

    $page->assertAttribute(MENU.' button:has-text("Місця")', 'aria-expanded', 'false')
        ->keys(':focus', 'Enter')
        ->assertAttribute(MENU.' button:has-text("Місця")', 'aria-expanded', 'true')
        ->keys(':focus', 'Tab');

    expect(focusedText($page))->toBe('Міста');

    $page->keys(':focus', 'Tab');

    expect(focusedText($page))->toBe('Вулиці');

    $page->keys(MENU.' button:has-text("Місця")', 'Space')
        ->assertAttribute(MENU.' button:has-text("Місця")', 'aria-expanded', 'false');

    BrowserAssertions::assertConsoleClean($page);
});

it('opens the group of the active item', function () {
    $page = visit(route('admin.test.cities', absolute: false));

    $page->assertAttribute(MENU.' button:has-text("Місця")', 'aria-expanded', 'true')
        ->assertAttribute(MENU.' a:has-text("Міста")', 'aria-current', 'page');
});

function menuWidth(AwaitableWebpage|PendingAwaitablePage $page): int
{
    return (int) $page->script('Math.round(document.querySelector("#main-menu").getBoundingClientRect().width)');
}

it('collapses the menu to icons and remembers it on every page and visit', function () {
    $page = visit('/admin')->resize(1440, 900);

    expect(menuWidth($page))->toBe(240);

    $page->click(TOGGLE)
        ->assertAttribute(TOGGLE, 'aria-expanded', 'false');

    expect(menuWidth($page))->toBe(49)
        ->and($page->script('localStorage.getItem("dcrm.sidebar")'))->toBe('collapsed');

    expect($page->script('document.querySelector(\'#main-menu a[href="/admin/countries"] span\').getBoundingClientRect().width'))->toBeLessThanOrEqual(1);

    $page->hover(MENU.' a[href="/admin/countries"]')
        ->wait(0.5)
        ->assertVisible('[role="tooltip"]:has-text("Тестові записи")');

    $page->click(MENU.' a[href="/admin/regions"]')
        ->assertSeeIn('#content h1', 'Регіони');

    expect(menuWidth($page))->toBe(49);

    $page->navigate('/admin')->assertSee('Розділи — у меню');

    expect(menuWidth($page))->toBe(49)
        ->and($page->script('document.documentElement.dataset.sidebar'))->toBe('collapsed');

    $page->click(TOGGLE);

    expect(menuWidth($page))->toBe(240)
        ->and($page->script('localStorage.getItem("dcrm.sidebar")'))->toBe('expanded');

    BrowserAssertions::assertConsoleClean($page);
});

it('opens the items of a group in a flyout in the collapsed menu', function () {
    $page = visit('/admin')->resize(1440, 900);

    $page->click(TOGGLE)
        ->hover('[data-menu-group="places"]')
        ->wait(0.2)
        ->assertVisible('[role="menu"] a:has-text("Міста")');

    $page->hover('#content h1')
        ->wait(0.3)
        ->assertMissing('[role="menu"]');

    $page->keys('[data-menu-group="places"]', 'Enter')
        ->wait(0.2)
        ->assertVisible('[role="menu"] a:has-text("Міста")');

    expect(focusedText($page))->toBe('Міста');

    $page->keys(':focus', 'ArrowDown');

    expect(focusedText($page))->toBe('Вулиці');

    $page->keys(':focus', 'Enter')
        ->assertSee('Streets')
        ->assertMissing('[role="menu"]');

    BrowserAssertions::assertConsoleClean($page);
});

it('opens the full menu below 1280 px even when it is collapsed', function () {
    $page = visit('/admin')->resize(1440, 900);

    $page->click(TOGGLE);

    expect(menuWidth($page))->toBe(49);

    $page->resize(1024, 768)
        ->click(TOGGLE)
        ->assertVisible('#main-menu a:has-text("Тестові записи")');

    expect(menuWidth($page))->toBe(240)
        ->and($page->script('localStorage.getItem("dcrm.sidebar")'))->toBe('collapsed');
});
