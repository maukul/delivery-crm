<?php

use Illuminate\Support\Carbon;
use Tests\Fixtures\Models\Country;
use Tests\Support\Browser\BrowserAssertions;

const TRASH_ROWS = '#content tbody tr[data-row-id]';

/**
 * Move countries with these names to the trash one minute apart, the first
 * one last, so it heads the trash. The newest one was deleted at
 * 2026-12-03 12:05 UTC.
 *
 * @param  list<array<string, string>>  $names
 */
function trashCountries(array $names): void
{
    $deletedAt = Carbon::parse('2026-12-03 12:05:00', 'UTC');

    foreach ($names as $index => $name) {
        $country = Country::factory()->create(['name' => $name]);
        $country->deleted_at = $deletedAt->copy()->subMinutes($index);
        $country->save();
    }
}

/**
 * @return list<array<string, string>>
 */
function numberedNames(string $name, int $count): array
{
    return array_map(fn (int $number) => ['uk' => "{$name} {$number}"], range(1, $count));
}

function rowCount(int $count): string
{
    return "document.querySelectorAll('".TRASH_ROWS."').length === {$count}";
}

it('shows a page of deleted records, newest first, with dates and the total', function () {
    trashCountries(numberedNames('Країна', 30));

    $page = visit('/admin/countries/trash');

    $page->assertSeeIn('#content h1', 'Кошик: Тестові записи')
        ->assertAttribute('#content a[data-action="list"]', 'href', url('/admin/countries'))
        ->assertSeeIn('#content a[data-action="list"]', 'До списку')
        ->assertCount(TRASH_ROWS, 25)
        ->assertSeeIn(TRASH_ROWS.':first-child', 'Країна 1')
        ->assertSeeIn(TRASH_ROWS.':first-child', '03.12.2026 14:05')
        ->assertSeeIn(TRASH_ROWS.':nth-child(2)', '03.12.2026 14:04')
        ->assertSee('1–25 із 30');

    BrowserAssertions::assertConsoleClean($page);
});

it('searches while typing and keeps the search in the address', function () {
    trashCountries([...numberedNames('Київ', 30), ...numberedNames('Львів', 5)]);

    $page = visit('/admin/countries/trash');

    $page->assertSee('1–25 із 35')
        ->fill('[data-search-field]', 'киї');
    BrowserAssertions::waitUntil($page, "document.body.innerText.includes('1–25 із 30')");
    $page->assertQueryStringHas('search', 'киї')
        ->assertFocused('[data-search-field]');

    $page->fill('[data-search-field]', 'ки');
    BrowserAssertions::waitUntil($page, "document.body.innerText.includes('1–25 із 35')");

    $page->fill('[data-search-field]', 'киї')
        ->keys('[data-search-field]', 'Enter');
    BrowserAssertions::waitUntil($page, "document.body.innerText.includes('1–25 із 30')");

    $page->click('[data-control="next"]');
    BrowserAssertions::waitUntil($page, "document.body.innerText.includes('26–30 із 30')");
    $page->assertQueryStringHas('page', '2')
        ->assertQueryStringHas('search', 'киї')
        ->assertFocused('[data-control="next"]');

    $page->refresh()
        ->assertSee('26–30 із 30')
        ->assertValue('[data-search-field]', 'киї');

    $page->back();
    BrowserAssertions::waitUntil($page, "document.body.innerText.includes('1–25 із 30')");
    $page->assertValue('[data-search-field]', 'киї')
        ->assertQueryStringMissing('page');

    $page->click('[data-control="next"]');
    BrowserAssertions::waitUntil($page, "document.body.innerText.includes('26–30 із 30')");
    $page->fill('[data-search-field]', 'київ 1');
    BrowserAssertions::waitUntil($page, "new URL(location.href).searchParams.get('search') === 'київ 1'");
    $page->assertQueryStringMissing('page');

    BrowserAssertions::assertConsoleClean($page);
});

it('names the other languages that have matches', function () {
    trashCountries([
        ['uk' => 'Кирилівка', 'en' => 'Kyrylivka'],
        ['uk' => 'Кириківка', 'ru' => 'Кириковка'],
        ['uk' => 'Кирилів'],
    ]);

    $page = visit('/admin/countries/trash?search=кир');

    $page->assertCount(TRASH_ROWS, 3)
        ->assertMissing('[data-other-locales]')
        ->click('#locale-switcher')
        ->click('[role="menuitemradio"][lang="en"]')
        ->assertSee('Nothing found')
        ->assertSeeIn('[data-other-locales]', 'Found in other languages: Ukrainian — 3, Russian — 1')
        ->assertCount('[data-other-locales] a, [data-other-locales] button', 0);

    BrowserAssertions::assertConsoleClean($page);
});

it('tells an empty trash from a search without matches', function () {
    $page = visit('/admin/countries/trash');

    $page->assertSee('Кошик порожній')
        ->assertDontSee('Скинути пошук');

    trashCountries([['uk' => 'Київ'], ['uk' => 'Львів']]);

    $page->navigate('/admin/countries/trash?search=одеса')
        ->assertSee('Нічого не знайдено')
        ->assertDontSee('Кошик порожній')
        ->click('Скинути пошук');
    BrowserAssertions::waitUntil($page, rowCount(2));
    $page->assertValue('[data-search-field]', '')
        ->assertQueryStringMissing('search');

    BrowserAssertions::assertConsoleClean($page);
});

it('shows the answer to the newest search even when an older one comes later', function () {
    trashCountries([['uk' => 'Київ'], ['uk' => 'Хутір Киї'], ['uk' => 'Львів']]);

    $page = visit('/admin/countries/trash');
    $page->script("window.__requestDelays = [{ param: 'search', value: 'киї', ms: 1500 }]");

    $page->fill('[data-search-field]', 'киї');
    BrowserAssertions::waitUntil($page, "document.querySelector('#content table[aria-busy=\"true\"]') !== null");

    $page->fill('[data-search-field]', 'київ');
    BrowserAssertions::waitUntil($page, rowCount(1));
    $page->assertSeeIn(TRASH_ROWS, 'Київ')
        ->wait(2)
        ->assertCount(TRASH_ROWS, 1)
        ->assertSeeIn(TRASH_ROWS, 'Київ')
        ->assertMissing('#content table[aria-busy="true"]')
        ->assertQueryStringHas('search', 'київ');

    BrowserAssertions::assertConsoleClean($page);
});

it('keeps typing that goes on while an earlier search is answered', function () {
    trashCountries([['uk' => 'Київ'], ['uk' => 'Хутір Киї'], ['uk' => 'Львів']]);

    $page = visit('/admin/countries/trash');
    $page->script("window.__requestDelays = [{ param: 'search', value: 'киї', ms: 200 }]");

    $page->fill('[data-search-field]', 'киї');
    BrowserAssertions::waitUntil($page, "document.querySelector('#content table[aria-busy=\"true\"]') !== null");
    $page->append('[data-search-field]', 'в');
    BrowserAssertions::waitUntil($page, "new URL(location.href).searchParams.get('search') === 'киї'");
    $page->assertValue('[data-search-field]', 'київ');

    BrowserAssertions::waitUntil($page, "new URL(location.href).searchParams.get('search') === 'київ'");
    BrowserAssertions::waitUntil($page, rowCount(1));
    $page->assertValue('[data-search-field]', 'київ');

    BrowserAssertions::assertConsoleClean($page);
});
