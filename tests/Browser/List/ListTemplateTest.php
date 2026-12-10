<?php

use Tests\Fixtures\Models\Country;
use Tests\Support\Browser\BrowserAssertions;

const LIST_ROWS = '#content tbody tr[data-row-id]';

const LIST_DIALOG = '[role="alertdialog"]';

function listRowAction(Country $country, string $action): string
{
    return LIST_ROWS."[data-row-id=\"{$country->id}\"] [data-action=\"{$action}\"]";
}

/**
 * Names in the first column of the list, top to bottom.
 */
function listNames(): string
{
    return "Array.from(document.querySelectorAll('".LIST_ROWS."')).map((row) => row.cells[0].textContent.trim()).join(',')";
}

function waitForListNames(mixed $page, string ...$names): void
{
    BrowserAssertions::waitUntil($page, listNames()." === '".implode(',', $names)."'");
}

it('shows the code in the monospace type level', function () {
    Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);

    $page = visit('/admin/countries');

    $page->assertSeeIn(LIST_ROWS.' td:nth-child(2)', 'UA')
        ->assertAttributeContains(LIST_ROWS.' td:nth-child(2)', 'class', 'font-mono')
        ->assertAttributeContains(LIST_ROWS.' td:nth-child(2)', 'class', 'text-mono');
});

it('shows the title with its actions, the table and the pages', function () {
    Country::factory()->count(30)->create();

    $page = visit('/admin/countries');

    $page->assertSeeIn('#content h1', 'Тестові записи')
        ->assertSeeIn('#content a[data-action="create"]', 'Створити')
        ->assertAttribute('#content a[data-action="create"]', 'href', url('/admin/countries/create'))
        ->assertAttribute('#content a[data-action="trash"]', 'href', url('/admin/countries/trash'))
        ->assertCount(LIST_ROWS, 25)
        ->assertVisible('#content nav[aria-label] [data-control="next"]');

    BrowserAssertions::assertConsoleClean($page);
});

it('offers to create the first record in an empty list', function () {
    $page = visit('/admin/countries');

    $page->assertSee('Записів ще немає')
        ->assertSee('Тестових записів ще немає.')
        ->assertAttribute('#content a[data-action="create-empty"]', 'href', url('/admin/countries/create'));
});

it('resets the filters when nothing matches them', function () {
    Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща']]);

    $page = visit('/admin/countries?search=Франція&filter[code]=FR');

    $page->assertSee('Нічого не знайдено')
        ->assertMissing('#content a[data-action="create-empty"]')
        ->click('#content [data-action="reset-all"]');

    waitForListNames($page, 'Україна', 'Польща');
    $page->assertScript('window.location.search', '')
        ->assertValue('[data-search-field]', '');
});

it('sorts by a column: ascending, descending, then the default order', function () {
    Country::factory()->withArea(100)->create(['name' => ['uk' => 'Бета']]);
    Country::factory()->withArea(2000.5)->create(['name' => ['uk' => 'Альфа']]);
    Country::factory()->create(['name' => ['uk' => 'Гамма']]);

    $page = visit('/admin/countries');
    $nameHeader = '#content thead th:nth-child(1)';

    $page->assertAttribute($nameHeader, 'aria-sort', 'none')
        ->assertAttributeContains('#content thead th:nth-child(3)', 'class', 'text-end')
        ->assertAttributeContains(LIST_ROWS.':first-child td:nth-child(3)', 'class', 'text-end')
        ->assertSeeIn(LIST_ROWS.':nth-child(2) td:nth-child(3)', '2 000,5');

    $page->click("{$nameHeader} button");
    waitForListNames($page, 'Альфа', 'Бета', 'Гамма');
    $page->assertAttribute($nameHeader, 'aria-sort', 'ascending')
        ->assertScript('new URLSearchParams(window.location.search).get("sort")', 'name')
        ->assertScript('new URLSearchParams(window.location.search).get("direction")', 'asc');

    $page->click("{$nameHeader} button");
    waitForListNames($page, 'Гамма', 'Бета', 'Альфа');
    $page->assertAttribute($nameHeader, 'aria-sort', 'descending');

    $page->click("{$nameHeader} button");
    waitForListNames($page, 'Бета', 'Альфа', 'Гамма');
    $page->assertAttribute($nameHeader, 'aria-sort', 'none')
        ->assertScript('window.location.search', '');
});

it('applies filters from the address, counts them without the search and resets them', function () {
    Country::factory()->withArea(603628)->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    Country::factory()->create(['code' => 'UK', 'name' => ['uk' => 'Українка']]);
    Country::factory()->withArea(312696)->create(['code' => 'PL', 'name' => ['uk' => 'Польща']]);

    $page = visit('/admin/countries?search=Укр');

    waitForListNames($page, 'Україна', 'Українка');
    $page->assertSee('Фільтри не застосовано')
        ->type('#filter-code', 'ua')
        ->click('#filter-has-area')
        ->click('[role="option"]:first-child')
        ->press('Застосувати');

    waitForListNames($page, 'Україна');
    $page->assertSeeIn('#content form [role="status"]', '2')
        ->assertSeeIn('#content form [role="status"]', 'Активні фільтри')
        ->assertScript('new URLSearchParams(window.location.search).get("filter[code]")', 'ua')
        ->assertScript('new URLSearchParams(window.location.search).get("filter[has_area]")', '1');

    $page->navigate('/admin/countries'.$page->script('window.location.search'));
    waitForListNames($page, 'Україна');
    $page->assertValue('#filter-code', 'ua')
        ->assertSeeIn('#content form [role="status"]', '2');

    $page->press('Скинути');
    waitForListNames($page, 'Україна', 'Українка');
    $page->assertSee('Фільтри не застосовано')
        ->assertValue('#filter-code', '')
        ->assertScript('window.location.search', '?search=%D0%A3%D0%BA%D1%80');
});

it('returns to the first page when the filters are reset', function () {
    Country::factory()->withArea()->count(30)->create();

    $page = visit('/admin/countries?filter[has_area]=1&page=2');

    $page->assertCount(LIST_ROWS, 5)
        ->press('Скинути');
    BrowserAssertions::waitUntil($page, "window.location.search === ''");

    $page->assertCount(LIST_ROWS, 25);
});

it('shows only the actions the staff member may take', function () {
    $this->actingWithPermissions(['countries.view', 'countries.update']);
    $country = Country::factory()->create();

    $page = visit('/admin/countries');
    $row = LIST_ROWS."[data-row-id=\"{$country->id}\"]";

    $page->assertAttribute("{$row} a[data-action=\"edit\"]", 'href', url("/admin/countries/{$country->id}/edit"))
        ->assertMissing("{$row} [data-action=\"delete\"]")
        ->assertMissing('#content [data-action="create"]')
        ->assertMissing('#content [data-action="trash"]');
});

it('shows every action with all permissions', function () {
    $country = Country::factory()->create();

    $page = visit('/admin/countries');
    $row = LIST_ROWS."[data-row-id=\"{$country->id}\"]";

    $page->assertVisible("{$row} a[data-action=\"edit\"]")
        ->assertVisible("{$row} button[data-action=\"delete\"]")
        ->assertVisible('#content [data-action="create"]')
        ->assertVisible('#content [data-action="trash"]')
        ->click("{$row} button[data-action=\"delete\"]")
        ->assertSeeIn(LIST_DIALOG, 'Видалити в кошик?');
});

it('confirms a move to the trash with the record name and focus on cancel', function () {
    $kyiv = Country::factory()->create(['name' => ['uk' => 'Київ']]);

    $page = visit('/admin/countries');

    $page->click(listRowAction($kyiv, 'delete'))
        ->assertSeeIn(LIST_DIALOG, 'Видалити в кошик?')
        ->assertSeeIn(LIST_DIALOG, 'Запис «Київ» потрапить у кошик. Його можна буде відновити.')
        ->assertSeeIn('[data-dialog-confirm]', 'Видалити в кошик')
        ->assertFocused('[data-dialog-cancel]')
        ->keys('[data-dialog-cancel]', 'Escape')
        ->assertMissing(LIST_DIALOG)
        ->assertFocused(listRowAction($kyiv, 'delete'));

    $page->click(listRowAction($kyiv, 'delete'))
        ->click(LIST_DIALOG.' header button')
        ->assertMissing(LIST_DIALOG)
        ->assertFocused(listRowAction($kyiv, 'delete'));

    expect($kyiv->fresh()->trashed())->toBeFalse();

    BrowserAssertions::assertConsoleClean($page);
});

it('moves focus to the same action in the next, then the previous row, then the heading', function () {
    [$a, $b, $c] = array_map(
        fn (string $name) => Country::factory()->create(['name' => ['uk' => $name]]),
        ['A', 'B', 'C'],
    );

    $page = visit('/admin/countries');

    foreach ([[$b, listRowAction($c, 'delete'), 'A,C'], [$c, listRowAction($a, 'delete'), 'A'], [$a, '#content h1', '']] as [$record, $focus, $left]) {
        $page->click(listRowAction($record, 'delete'))
            ->click('[data-dialog-confirm]');
        BrowserAssertions::waitUntil($page, listNames()." === '{$left}' && document.querySelector('".LIST_DIALOG."') === null");
        $page->assertFocused($focus)
            ->assertSee("Запис «{$record->name->get()}» переміщено в кошик");

        expect($record->fresh()->trashed())->toBeTrue();
    }
});
