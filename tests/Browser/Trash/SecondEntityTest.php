<?php

use Illuminate\Support\Carbon;
use Tests\Support\Browser\BrowserAssertions;

const ENTITY_TRASH_ROWS = '#content tbody tr[data-row-id]';

/**
 * Section names of the test entities in the menu.
 */
const TRASH_SECTIONS = ['countries' => 'Тестові записи', 'regions' => 'Регіони'];

it('lists the trash of every entity with the same page', function (TrashEntity $entity) {
    Carbon::setTestNow('2026-12-03 12:05:00 UTC');

    foreach (range(1, 30) as $number) {
        $entity->createTrashed(['name' => ['uk' => "Запис {$number}", 'en' => "Record {$number}"]]);
    }

    Carbon::setTestNow();

    $page = visit($entity->url('trash'));

    $page->assertSeeIn('#content h1', 'Кошик: '.TRASH_SECTIONS[$entity->resource])
        ->assertAttribute('#content a[data-action="list"]', 'href', url($entity->url()))
        ->assertCount(ENTITY_TRASH_ROWS, 25)
        ->assertSeeIn(ENTITY_TRASH_ROWS.':first-child', '03.12.2026 14:05')
        ->assertSee('1–25 із 30');

    BrowserAssertions::assertConsoleClean($page);
})->with('trash entities');

it('names the other languages with matches for every entity', function (TrashEntity $entity) {
    $entity->createTrashed(['name' => ['uk' => 'Кирилівка', 'en' => 'Kyrylivka']]);
    $entity->createTrashed(['name' => ['uk' => 'Кириківка', 'ru' => 'Кириковка', 'en' => 'Kyrykivka']]);
    $entity->createTrashed(['name' => ['uk' => 'Кирилів', 'en' => 'Kyryliv']]);

    $page = visit($entity->url('trash').'?search=кир');

    $page->assertCount(ENTITY_TRASH_ROWS, 3)
        ->assertMissing('[data-other-locales]')
        ->click('#locale-switcher')
        ->click('[role="menuitemradio"][lang="en"]')
        ->assertSee('Nothing found')
        ->assertSeeIn('[data-other-locales]', 'Found in other languages: Ukrainian — 3, Russian — 1');

    BrowserAssertions::assertConsoleClean($page);
})->with('trash entities');

it('tells an empty trash from a search without matches for every entity', function (TrashEntity $entity) {
    $page = visit($entity->url('trash'));

    $page->assertSee('Кошик порожній');

    $entity->createTrashed(['name' => ['uk' => 'Київ', 'en' => 'Kyiv']]);

    $page->navigate($entity->url('trash').'?search=одеса')
        ->assertSee('Нічого не знайдено')
        ->click('Скинути пошук');
    BrowserAssertions::waitUntil($page, "document.querySelectorAll('".ENTITY_TRASH_ROWS."').length === 1");
    $page->assertQueryStringMissing('search');

    BrowserAssertions::assertConsoleClean($page);
})->with('trash entities');
