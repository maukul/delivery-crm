<?php

use Tests\Fixtures\Models\Country;
use Tests\Support\Browser\BrowserAssertions;

const SAVE = '#content [data-action="save"]';

function editableCountry(): Country
{
    return Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
}

function waitForPath(mixed $page, string $path): void
{
    BrowserAssertions::waitUntil($page, "window.location.pathname === '{$path}'");
}

it('returns to the list on cancel', function () {
    $country = editableCountry();

    $page = visit('/admin/countries');

    $page->click("#content tr[data-row-id=\"{$country->id}\"] [data-action=\"edit\"]");
    waitForPath($page, "/admin/countries/{$country->id}/edit");
    $page->assertSeeIn('#content h1', 'Редагування: Україна')
        ->click('#content [data-action="cancel"]');
    waitForPath($page, '/admin/countries');

    $page->assertSeeIn('#content h1', 'Тестові записи');
});

it('returns to the list on cancel when the form was opened directly', function () {
    $country = editableCountry();

    $page = visit("/admin/countries/{$country->id}/edit");

    $page->click('#content [data-action="cancel"]');
    waitForPath($page, '/admin/countries');

    $page->assertSeeIn('#content h1', 'Тестові записи');
});

it('sends the form with Enter in a field', function () {
    $country = editableCountry();

    $page = visit("/admin/countries/{$country->id}/edit");

    $page->type('#field-code', 'PL')
        ->keys('#field-code', 'Enter');
    waitForPath($page, '/admin/countries');
    $page->assertSee('Запис «Україна» збережено.');

    expect($country->fresh()->code)->toBe('PL');
});

it('sends one request when Save is pressed twice and shows it running', function () {
    $country = editableCountry();
    $this->countRequests();
    $path = "/admin/countries/{$country->id}";

    $page = visit("/admin/countries/{$country->id}/edit");
    $page->script("window.__requestDelays = [{ path: '{$path}', ms: 1000 }]");

    $save = SAVE;
    $saveState = $page->script(<<<JS
        (async () => {
            const save = () => document.querySelector('{$save}');
            save().click();
            save().click();
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));

            return { busy: save().getAttribute('aria-busy'), text: save().innerText.trim() };
        })()
        JS);

    expect($saveState)->toBe(['busy' => 'true', 'text' => 'Збереження…']);
    waitForPath($page, '/admin/countries');

    expect($this->requestCount('PUT', $path))->toBe(1);
});

it('keeps what was typed after an expired session and saves on the second try', function () {
    $this->withCsrf();
    $country = editableCountry();

    $page = visit("/admin/countries/{$country->id}/edit");

    $page->type('#field-name-uk', 'Нова Україна');
    $this->expireXsrfCookie($page);
    $page->click(SAVE)
        ->assertSee('Сесія застаріла. Натисніть «Зберегти» ще раз.')
        ->assertValue('#field-name-uk', 'Нова Україна')
        ->assertPathIs("/admin/countries/{$country->id}/edit");

    expect($country->fresh()->name->get())->toBe('Україна');

    $page->click(SAVE);
    waitForPath($page, '/admin/countries');
    $page->assertSee('Запис «Нова Україна» збережено.');

    expect($country->fresh()->name->get())->toBe('Нова Україна');
});

it('keeps what was typed without a connection', function () {
    $country = editableCountry();

    $page = visit("/admin/countries/{$country->id}/edit");

    $page->type('#field-name-uk', 'Нова Україна');
    $this->goOffline($page);
    $page->click(SAVE)
        ->assertSee("Немає зв'язку з сервером")
        ->assertValue('#field-name-uk', 'Нова Україна')
        ->assertAttributeMissing(SAVE, 'aria-busy');
    $this->goOnline($page);

    BrowserAssertions::assertConsoleClean($page, ['ERR_INTERNET_DISCONNECTED']);

    expect($country->fresh()->name->get())->toBe('Україна');
});

const DISCARD_DIALOG = '[role="alertdialog"]';

it('asks before leaving a changed form by the menu, Back and Cancel', function (string $leave, string $destination) {
    $country = editableCountry();

    $page = visit('/admin/countries');
    $page->click("#content tr[data-row-id=\"{$country->id}\"] [data-action=\"edit\"]");
    waitForPath($page, "/admin/countries/{$country->id}/edit");
    $page->type('#field-code', 'PL');

    $page->script($leave);
    $page->assertSeeIn(DISCARD_DIALOG, 'Закрити без збереження?')
        ->assertSeeIn(DISCARD_DIALOG, 'Внесені зміни буде втрачено.')
        ->click('[data-dialog-cancel]')
        ->assertMissing(DISCARD_DIALOG)
        ->assertPathIs("/admin/countries/{$country->id}/edit")
        ->assertValue('#field-code', 'PL');

    $page->script($leave);
    $page->assertSeeIn('[data-dialog-confirm]', 'Закрити без збереження')
        ->click('[data-dialog-confirm]');
    waitForPath($page, $destination);

    expect($country->fresh()->code)->toBe('UA');
})->with([
    'a menu item' => ["document.querySelector('#main-menu a[href=\"/admin/regions\"]').click()", '/admin/regions'],
    'Back in the browser' => ['history.back()', '/admin/countries'],
    'Cancel' => ["document.querySelector('#content [data-action=\"cancel\"]').click()", '/admin/countries'],
]);

it('leaves an unchanged form without asking', function () {
    $country = editableCountry();

    $page = visit("/admin/countries/{$country->id}/edit");

    $page->click('#main-menu a[href="/admin/regions"]');
    waitForPath($page, '/admin/regions');

    $page->assertMissing(DISCARD_DIALOG);
});

it('leaves a saved form without asking', function () {
    $country = editableCountry();

    $page = visit("/admin/countries/{$country->id}/edit");

    $page->type('#field-code', 'PL')
        ->click(SAVE);
    waitForPath($page, '/admin/countries');
    $page->click('#main-menu a[href="/admin/regions"]');
    waitForPath($page, '/admin/regions');

    $page->assertMissing(DISCARD_DIALOG);
});

it('labels every kind of field, marks it required and links its error', function () {
    $page = visit('/admin/test/fields-demo');

    $page->click(SAVE)
        ->assertVisible('#field-note-error');

    foreach (['note', 'description', 'weight', 'kind', 'fragile', 'insured'] as $field) {
        $page->assertPresent("label[for=\"field-{$field}\"]")
            ->assertSeeIn("label[for=\"field-{$field}\"]", '(обов’язкове)')
            ->assertPresent("#field-{$field}-error svg")
            ->assertAttributeContains("#field-{$field}", 'aria-describedby', "field-{$field}-error")
            ->assertAttribute("#field-{$field}", 'aria-invalid', 'true');
    }

    $page->assertSeeIn('#field-delivery-label', '(обов’язкове)')
        ->assertPresent('#field-delivery-error svg')
        ->assertAttributeContains('[role="radiogroup"]', 'aria-describedby', 'field-delivery-error');

    foreach (['fragile', 'insured'] as $field) {
        $page->assertScript("document.getElementById('field-{$field}-error').previousElementSibling.contains(document.getElementById('field-{$field}'))", true);
    }

    $page->assertScript("document.getElementById('field-delivery-error').parentElement.tagName", 'FIELDSET')
        ->assertScript("document.getElementById('field-delivery-error').parentElement.lastElementChild.id", 'field-delivery-error');
});

it('reads numbers with a comma, a point or spaces and checks format and limits', function () {
    $page = visit('/admin/test/fields-demo');

    $page->assertScript("document.getElementById('field-weight').parentElement.textContent.includes('кг')", true);

    foreach (['12,5' => '12,5', '12.5' => '12,5', '1 000' => '1000'] as $typed => $shown) {
        $page->type('#field-weight', $typed)
            ->keys('#field-weight', 'Tab')
            ->assertValue('#field-weight', $shown)
            ->assertMissing('#field-weight-error');
    }

    $page->type('#field-weight', 'abc')
        ->keys('#field-weight', 'Tab')
        ->assertSeeIn('#field-weight-error', 'Введіть число, наприклад 12,5.');

    $page->type('#field-weight', '-1')
        ->keys('#field-weight', 'Tab')
        ->assertMissing('#field-weight-error')
        ->click(SAVE)
        ->assertSeeIn('#field-weight-error', 'Вага')
        ->assertSeeIn('#field-weight-error', '1000');
});

it('shows numbers with the decimal point of English', function () {
    $page = visit('/admin/test/fields-demo');

    $page->click('#locale-switcher')
        ->click('[role="menuitemradio"][lang="en"]')
        ->assertAttribute('html[lang]', 'lang', 'en')
        ->type('#field-weight', '12,5')
        ->keys('#field-weight', 'Tab')
        ->assertValue('#field-weight', '12.5')
        ->assertScript("document.getElementById('field-weight').parentElement.textContent.includes('kg')", true);
});

it('asks again after a save that stays on the same form', function () {
    $page = visit('/admin/test/fields-demo');

    $page->click('#content [role="tab"]:nth-child(3)')
        ->type('#field-title-en', 'Kyiv')
        ->type('#field-note', 'Примітка')
        ->type('#field-description', 'Опис')
        ->type('#field-weight', '12,5')
        ->click('#field-kind')
        ->click('[role="option"]:first-child')
        ->click('#field-fragile')
        ->click('[role="radio"][value="door"]')
        ->click('#field-insured')
        ->click(SAVE)
        ->assertSee('Запис «Київ» збережено.')
        ->assertPathIs('/admin/test/fields-demo');

    $page->type('#field-note', 'Інша примітка')
        ->click('#main-menu a[href="/admin/regions"]')
        ->assertSeeIn(DISCARD_DIALOG, 'Закрити без збереження?');
});

it('goes back once when Back is pressed again while the question is open', function () {
    $country = editableCountry();

    $page = visit('/admin');
    $page->click('#main-menu a[href="/admin/countries"]');
    waitForPath($page, '/admin/countries');
    $page->click("#content tr[data-row-id=\"{$country->id}\"] [data-action=\"edit\"]");
    waitForPath($page, "/admin/countries/{$country->id}/edit");
    $page->type('#field-code', 'PL');

    $page->script('history.back()');
    $page->assertVisible(DISCARD_DIALOG);
    $page->script('history.back()');
    $page->wait(0.3)
        ->click('[data-dialog-confirm]');
    waitForPath($page, '/admin/countries');
    $page->wait(0.5)
        ->assertPathIs('/admin/countries');
});
