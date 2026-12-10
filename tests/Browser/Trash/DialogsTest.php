<?php

use Illuminate\Support\Carbon;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;
use Tests\Support\Browser\BrowserAssertions;

const TRASH_DIALOG = '[role="alertdialog"]';

/**
 * Countries in the trash, shown in the given order (the first one deleted last).
 *
 * @return list<Country>
 */
function countriesInTrash(string ...$names): array
{
    $deletedAt = Carbon::parse('2026-12-03 12:05:00', 'UTC');
    $countries = [];

    foreach ($names as $index => $name) {
        $country = Country::factory()->create(['name' => ['uk' => $name]]);
        $country->deleted_at = $deletedAt->copy()->subMinutes($index);
        $country->save();
        $countries[] = $country;
    }

    return $countries;
}

function rowAction(Country|Region $record, string $action): string
{
    return "#content tr[data-row-id=\"{$record->getKey()}\"] [data-action=\"{$action}\"]";
}

function isTrashed(Country|Region $record): bool
{
    return $record::withTrashed()->findOrFail($record->getKey())->trashed();
}

it('confirms a restore with the record name and focus on cancel', function () {
    [$kyiv] = countriesInTrash('Київ');

    $page = visit('/admin/countries/trash');

    $page->click(rowAction($kyiv, 'restore'))
        ->assertSeeIn(TRASH_DIALOG, 'Відновити запис?')
        ->assertSeeIn(TRASH_DIALOG, 'Запис «Київ» повернеться в список розділу.')
        ->assertFocused('[data-dialog-cancel]')
        ->click('[data-dialog-cancel]')
        ->assertMissing(TRASH_DIALOG)
        ->assertFocused(rowAction($kyiv, 'restore'));

    expect(isTrashed($kyiv))->toBeTrue();

    $page->keys(rowAction($kyiv, 'restore'), 'Enter')
        ->click('[data-dialog-confirm]');
    BrowserAssertions::waitUntil($page, "document.querySelector('".TRASH_DIALOG."') === null");
    $page->assertSee('Кошик порожній')
        ->assertSee('Запис «Київ» відновлено');

    expect(isTrashed($kyiv))->toBeFalse();

    BrowserAssertions::assertConsoleClean($page);
});

it('confirms a permanent delete as an irreversible action and keeps focus inside the dialog', function () {
    [$kyiv] = countriesInTrash('Київ');

    $page = visit('/admin/countries/trash');

    $page->click(rowAction($kyiv, 'forceDelete'))
        ->assertSeeIn(TRASH_DIALOG, 'Видалити остаточно?')
        ->assertSeeIn(TRASH_DIALOG, 'Запис «Київ» буде видалено назавжди.')
        ->assertAttributeContains('[data-dialog-confirm]', 'class', 'bg-danger')
        ->assertAttributeContains('[data-dialog-cancel]', 'class', 'bg-secondary');

    foreach (range(1, 4) as $ignored) {
        $page->keys(':focus', 'Tab');
        $page->assertScript('document.activeElement.closest(\''.TRASH_DIALOG.'\') !== null');
    }

    $page->keys(':focus', 'Escape')
        ->assertMissing(TRASH_DIALOG)
        ->assertFocused(rowAction($kyiv, 'forceDelete'));

    BrowserAssertions::assertConsoleClean($page);
});

it('moves focus to the next row, then the previous one, then the heading', function () {
    [$a, $b, $c] = countriesInTrash('Країна A', 'Країна B', 'Країна C');

    $page = visit('/admin/countries/trash');

    $restore = function (Country $record) use ($page): void {
        $page->click(rowAction($record, 'restore'))
            ->click('[data-dialog-confirm]');
        BrowserAssertions::waitUntil($page, "document.querySelector('".rowAction($record, 'restore')."') === null");
    };

    $restore($b);
    $page->assertFocused(rowAction($c, 'restore'));

    $restore($c);
    $page->assertFocused(rowAction($a, 'restore'));

    $restore($a);
    $page->assertFocused('#content h1');

    BrowserAssertions::assertConsoleClean($page);
});

it('moves focus to the next row after a permanent delete', function () {
    [$a, $b] = countriesInTrash('Країна A', 'Країна B');

    $page = visit('/admin/countries/trash');

    $page->click(rowAction($a, 'forceDelete'))
        ->click('[data-dialog-confirm]');
    BrowserAssertions::waitUntil($page, "document.querySelector('".rowAction($a, 'forceDelete')."') === null");
    $page->assertFocused(rowAction($b, 'forceDelete'));

    expect(Country::withTrashed()->find($a->getKey()))->toBeNull();
});

it('sends one request when the action is pressed twice and shows it running', function () {
    [$kyiv] = countriesInTrash('Київ');
    $this->countRequests();
    $path = "/admin/countries/trash/{$kyiv->getKey()}/restore";

    $page = visit('/admin/countries/trash');
    $page->script("window.__requestDelays = [{ path: '{$path}', ms: 1000 }]");

    $page->click(rowAction($kyiv, 'restore'))
        ->script("document.querySelector('[data-dialog-confirm]').click(); document.querySelector('[data-dialog-confirm]').click()");
    $page->assertAttribute('[data-dialog-confirm]', 'aria-busy', 'true')
        ->assertSeeIn('[data-dialog-confirm]', 'Відновлення…');
    BrowserAssertions::waitUntil($page, "document.querySelector('".TRASH_DIALOG."') === null");

    expect($this->requestCount('PATCH', $path))->toBe(1);
});

it('acts only on the record its dialog was opened for', function () {
    [$a, $b] = countriesInTrash('Країна A', 'Країна B');

    $page = visit('/admin/countries/trash');

    $page->click(rowAction($a, 'restore'))
        ->click('[data-dialog-cancel]')
        ->click(rowAction($b, 'restore'))
        ->assertSeeIn(TRASH_DIALOG, 'Країна B')
        ->click('[data-dialog-confirm]');
    BrowserAssertions::waitUntil($page, "document.querySelector('".rowAction($b, 'restore')."') === null");

    expect(isTrashed($a))->toBeTrue()
        ->and(isTrashed($b))->toBeFalse();
});

it('warns and refreshes the list when another window has already restored the record', function () {
    [$kyiv] = countriesInTrash('Київ', 'Київщина');

    $page = visit('/admin/countries/trash?search=киї');
    $page->assertVisible(rowAction($kyiv, 'restore'));

    $kyiv->restore();

    $page->click(rowAction($kyiv, 'restore'))
        ->click('[data-dialog-confirm]')
        ->assertSee('Запис уже змінено в іншому вікні');
    BrowserAssertions::waitUntil($page, "document.querySelector('".rowAction($kyiv, 'restore')."') === null");
    $page->assertMissing(TRASH_DIALOG)
        ->assertPathIs('/admin/countries/trash')
        ->assertQueryStringHas('search', 'киї')
        ->assertValue('[data-search-field]', 'киї');

    BrowserAssertions::assertConsoleClean($page);
});

it('changes trash records only with requests that change state', function () {
    [$kyiv] = countriesInTrash('Київ');
    $this->countRequests();

    $page = visit('/admin/countries/trash');

    $page->assertCount('#content tbody a', 0)
        ->assertAttribute(rowAction($kyiv, 'restore'), 'type', 'button')
        ->assertAttribute(rowAction($kyiv, 'forceDelete'), 'type', 'button')
        ->click(rowAction($kyiv, 'restore'))
        ->click('[data-dialog-confirm]');
    BrowserAssertions::waitUntil($page, "document.querySelector('".TRASH_DIALOG."') === null");

    expect($this->requestCount('PATCH', "/admin/countries/trash/{$kyiv->getKey()}/restore"))->toBe(1)
        ->and($this->requestCount('GET', "/admin/countries/trash/{$kyiv->getKey()}/restore"))->toBe(0);
});

it('shows the previous page when an action empties the last one and keeps the search', function () {
    $countries = countriesInTrash(...array_map(fn (int $number) => "Київ {$number}", range(1, 26)));
    $last = end($countries);

    $page = visit('/admin/countries/trash?page=2');

    $page->assertSee('26–26 із 26')
        ->click(rowAction($last, 'restore'))
        ->click('[data-dialog-confirm]')
        ->assertSee('Запис «Київ 26» відновлено');
    BrowserAssertions::waitUntil($page, "document.body.innerText.includes('Усього: 25')");
    $page->assertQueryStringHas('page', '1')
        ->assertFocused(rowAction($countries[0], 'restore'));

    $page->navigate('/admin/countries/trash?search=київ 1')
        ->click(rowAction($countries[0], 'restore'))
        ->click('[data-dialog-confirm]');
    BrowserAssertions::waitUntil($page, "document.querySelector('".rowAction($countries[0], 'restore')."') === null");
    $page->assertQueryStringHas('search', 'київ 1')
        ->assertValue('[data-search-field]', 'київ 1');

    BrowserAssertions::assertConsoleClean($page);
});

it('keeps the dialog open after an expired session and lets the action pass on the next try', function () {
    $this->withCsrf();
    [$kyiv] = countriesInTrash('Київ');

    $page = visit('/admin/countries/trash');

    $page->click(rowAction($kyiv, 'restore'));
    $this->expireXsrfCookie($page);
    $page->click('[data-dialog-confirm]')
        ->assertSee('Сесія застаріла. Повторіть дію.')
        ->assertVisible(TRASH_DIALOG)
        ->assertAttributeMissing('[data-dialog-confirm]', 'aria-busy')
        ->assertFocused('[data-dialog-confirm]');

    expect(isTrashed($kyiv))->toBeTrue();

    $page->click('[data-dialog-confirm]');
    BrowserAssertions::waitUntil($page, "document.querySelector('".TRASH_DIALOG."') === null");

    expect(isTrashed($kyiv))->toBeFalse();
});

it('closes the dialog after a refusal and keeps focus on the same row', function () {
    $country = Country::factory()->create(['name' => ['uk' => 'Україна']]);
    $region = Region::factory()->for($country)->create(['name' => ['uk' => 'Київська область', 'en' => 'Kyiv Oblast']]);
    $region->delete();
    $country->delete();

    $page = visit('/admin/regions/trash');

    $page->click(rowAction($region, 'restore'))
        ->click('[data-dialog-confirm]')
        ->assertSee('батьківський запис «Україна» у кошику');
    BrowserAssertions::waitUntil($page, "document.querySelector('".TRASH_DIALOG."') === null");
    $page->assertFocused(rowAction($region, 'restore'));

    expect(isTrashed($region))->toBeTrue();

    BrowserAssertions::assertConsoleClean($page);
});

it('keeps the dialog open without a connection', function () {
    [$kyiv] = countriesInTrash('Київ');

    $page = visit('/admin/countries/trash');

    $page->click(rowAction($kyiv, 'restore'));
    $this->goOffline($page);
    $page->click('[data-dialog-confirm]')
        ->assertSee("Немає зв'язку з сервером")
        ->assertVisible(TRASH_DIALOG)
        ->assertAttributeMissing('[data-dialog-confirm]', 'aria-busy')
        ->assertFocused('[data-dialog-confirm]');
    $this->goOnline($page);

    expect(isTrashed($kyiv))->toBeTrue();
});
