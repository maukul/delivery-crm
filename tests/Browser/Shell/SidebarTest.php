<?php

use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Fixtures\FixtureMenuServiceProvider;
use Tests\Support\Browser\BrowserAssertions;

const MENU = 'nav[aria-label="Головне меню"]';

function focusedText(AwaitableWebpage|PendingAwaitablePage $page): string
{
    return trim((string) $page->script('document.activeElement?.textContent ?? ""'));
}

it('moves focus to the title of the page opened from the menu', function () {
    $page = visit('/admin');

    $page->click(MENU.' a:has-text("Тестові записи")')
        ->assertSee('Countries')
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
        ->keys('body:has(#content)', 'Tab');

    $order = [];

    foreach (range(1, 4) as $step) {
        $page->keys(':focus', 'Tab');
        $order[] = focusedText($page);

        expect($page->script('document.activeElement.matches(":focus-visible")'))->toBeTrue();
    }

    expect($order)->toBe(['Головна', 'Тестові записи', 'Регіони', 'Місця']);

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
