<?php

use App\Models\Currency;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Support\Browser\BrowserAssertions;
use Tests\Support\Browser\DictionaryWalk;

it('creates, finds, edits, trashes and restores a currency', function () {
    Currency::factory()->base()->create();

    DictionaryWalk::walk(
        resource: 'currencies',
        model: Currency::class,
        name: 'Долар США',
        fillForm: function (AwaitableWebpage|PendingAwaitablePage $page): void {
            $page->fill('#field-name-uk', 'Долар США')
                ->fill('#field-code', 'USD')
                ->fill('#field-rate', '41,234567');
        },
        search: 'долар',
        renamed: 'Долар Сполучених Штатів',
    );

    expect(Currency::query()->where('code', 'USD')->sole()->rate)->toBe('41.234567');
});

it('shows the rate in the number format of the interface language', function () {
    $usd = Currency::factory()->create(['code' => 'USD', 'name' => ['uk' => 'Долар США', 'en' => 'US Dollar'], 'rate' => '41.234567']);
    $row = DictionaryWalk::ROWS."[data-row-id=\"{$usd->id}\"]";

    $page = visit('/admin/currencies');

    $page->assertSeeIn($row, '41,234567')
        ->click('#locale-switcher')
        ->click('[role="menuitemradio"][lang="en"]');
    BrowserAssertions::waitUntil($page, "document.querySelector('{$row}').innerText.includes('41.234567')");
    $page->assertSeeIn($row, 'US Dollar');

    BrowserAssertions::assertConsoleClean($page);
});

it('keeps the rate of the hryvnia read-only and offers no delete for it', function () {
    $hryvnia = Currency::factory()->base()->create();

    $page = visit('/admin/currencies');

    $page->assertVisible(DictionaryWalk::rowAction($hryvnia, 'edit'))
        ->assertMissing(DictionaryWalk::rowAction($hryvnia, 'delete'))
        ->click(DictionaryWalk::rowAction($hryvnia, 'edit'));
    DictionaryWalk::waitForPath($page, "/admin/currencies/{$hryvnia->id}/edit");
    $page->assertAttribute('#field-rate', 'readonly', '')
        ->assertSee('Курс базової валюти завжди 1.')
        ->assertAttribute('#field-code', 'readonly', '');

    BrowserAssertions::assertConsoleClean($page);
});
