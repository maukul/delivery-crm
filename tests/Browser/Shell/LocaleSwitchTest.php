<?php

use Tests\Support\Browser\BrowserAssertions;

it('switches the interface language from the top bar and keeps focus on the switcher', function () {
    $page = visit('/admin');

    $page->assertSee('Розділи — у меню')
        ->click('#locale-switcher')
        ->assertAttribute('[role="menuitemradio"][lang="uk"]', 'aria-checked', 'true')
        ->assertAttribute('[role="menuitemradio"][lang="en"]', 'aria-checked', 'false')
        ->assertSee('Русский')
        ->click('[role="menuitemradio"][lang="en"]')
        ->assertSee('Sections are in the menu')
        ->assertAttribute('html[lang]', 'lang', 'en')
        ->assertPathIs('/admin')
        ->assertFocused('#locale-switcher')
        ->assertAttribute('#locale-switcher', 'aria-label', 'Interface language');

    $page->click('#locale-switcher')
        ->assertAttribute('[role="menuitemradio"][lang="en"]', 'aria-checked', 'true');

    BrowserAssertions::assertConsoleClean($page);
});
