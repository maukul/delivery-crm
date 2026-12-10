<?php

use Tests\Support\Browser\BrowserAssertions;

const MENU_BUTTON = '[aria-controls="main-menu"]';

it('opens the menu over the content below 1280 px and closes it with Escape', function () {
    $page = visit('/admin')->resize(1024, 768);

    $page->assertMissing('#main-menu')
        ->click(MENU_BUTTON)
        ->assertVisible('#main-menu')
        ->assertAttribute(MENU_BUTTON, 'aria-expanded', 'true');

    expect($page->script('document.querySelector("#main-menu").getBoundingClientRect().top'))
        ->toBe($page->script('document.querySelector("header").getBoundingClientRect().bottom'));

    $page
        ->keys(':focus', 'Escape')
        ->assertMissing('#main-menu')
        ->assertFocused(MENU_BUTTON);

    BrowserAssertions::assertConsoleClean($page);
});

it('closes the menu over the content with a click outside it', function () {
    $page = visit('/admin')->resize(1024, 768);

    $page->click(MENU_BUTTON)
        ->assertVisible('#main-menu');

    $page->script('document.elementFromPoint(900, 400).click()');

    $page->assertMissing('#main-menu');
});

it('closes the menu over the content when a page opens from it', function () {
    $page = visit('/admin')->resize(1024, 768);

    $page->click(MENU_BUTTON)
        ->click('#main-menu a[href="/admin/countries"]')
        ->assertSeeIn('#content h1', 'Тестові записи')
        ->assertMissing('#main-menu');
});

it('keeps focus inside the open menu', function () {
    $page = visit('/admin')->resize(1024, 768);

    $page->click(MENU_BUTTON);

    foreach (range(1, 8) as $step) {
        $page->keys(':focus', 'Tab');

        expect($page->script('document.querySelector("#main-menu").contains(document.activeElement)'))->toBeTrue();
    }
});

it('scrolls a wide table inside itself, not the page', function () {
    $page = visit(route('admin.test.wide-table', absolute: false))->resize(1024, 768);

    $widths = $page->script(<<<'JS'
        (() => {
            const scroller = document.querySelector('#content table').closest('.overflow-x-auto');

            return {
                page: document.documentElement.scrollWidth <= window.innerWidth,
                content: document.querySelector('#content').scrollWidth <= document.querySelector('#content').clientWidth,
                table: scroller.scrollWidth > scroller.clientWidth,
            };
        })()
        JS);

    expect($widths)->toBe(['page' => true, 'content' => true, 'table' => true]);
});

it('keeps the menu next to the content from 1280 px', function () {
    $page = visit('/admin')->resize(1280, 800);

    expect($page->script(<<<'JS'
        (() => {
            const menu = document.querySelector('#main-menu').getBoundingClientRect();
            const content = document.querySelector('#content').getBoundingClientRect();

            return getComputedStyle(document.querySelector('#main-menu')).position === 'static' && menu.right <= content.left;
        })()
        JS))->toBeTrue();
});
