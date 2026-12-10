<?php

use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Support\Browser\BrowserAssertions;
use Tests\Support\DesignSystem\DesignTokens;

beforeEach(function () {
    config(['app.debug' => false]);
});

/**
 * Check what every error page has and lacks: a link home, no menu and no switchers.
 */
function assertErrorPageFrame(AwaitableWebpage|PendingAwaitablePage $page): void
{
    $page->assertPresent('#content a[href="/admin"]')
        ->assertMissing('#main-menu')
        ->assertMissing('#locale-switcher')
        ->assertMissing('#theme-switcher');
}

it('shows error pages in the chosen language and theme', function () {
    $page = visit('/admin')->inDarkMode();

    $page->click('#locale-switcher')
        ->click('[role="menuitemradio"][lang="ru"]')
        ->assertSee('Разделы — в меню');

    $pages = [
        '/admin/test/403' => ['Ошибка 403', 'Нет доступа'],
        '/admin/does-not-exist' => ['Ошибка 404', 'Страница не найдена'],
        '/admin/test/500' => ['Ошибка 500', 'Ошибка на сервере'],
        '/admin/test/post-only' => ['Ошибка 405', 'Запрос не выполнен'],
    ];

    foreach ($pages as $uri => [$code, $title]) {
        $page->navigate($uri)
            ->assertSee($code)
            ->assertSeeIn('#content h1', $title)
            ->assertSee('На главную')
            ->assertAttribute('html[lang]', 'lang', 'ru');

        assertErrorPageFrame($page);

        expect(strtolower(trim((string) $page->script('getComputedStyle(document.body.querySelector("main")).backgroundColor'))))
            ->toBe((string) $page->script(sprintf(
                '(() => { const probe = document.createElement("div"); probe.style.color = "%s"; document.body.append(probe); const color = getComputedStyle(probe).color; probe.remove(); return color; })()',
                DesignTokens::load()->color('page', 'dark'),
            )));
    }

    BrowserAssertions::assertConsoleClean($page);
});

it('shows the maintenance page in Ukrainian', function () {
    config(['app.maintenance' => ['driver' => 'cache', 'store' => 'array']]);

    $this->app->maintenanceMode()->activate([]);

    $page = visit('/admin');

    $page->assertSee('Помилка 503')
        ->assertSeeIn('#content h1', 'Триває обслуговування')
        ->assertSee('Поверніться трохи пізніше.');

    assertErrorPageFrame($page);
});

it('offers to reload the page when the session expired on a full page load', function () {
    $this->withCsrf();

    $page = visit(route('admin.test.probe', absolute: false));

    $page->click('[data-test="plain-form"] button')
        ->assertSee('Помилка 419')
        ->assertSeeIn('#content h1', 'Сесія застаріла')
        ->assertSee('Оновити сторінку');

    assertErrorPageFrame($page);

    $page->click('#content button')
        ->assertSee('Probe page')
        ->assertPathIs('/admin/test/probe')
        ->assertDontSee('Помилка 419');
});

it('keeps exception details out of the page', function () {
    $page = visit('/admin/test/500');

    $page->assertSee('Помилка 500')
        ->assertDontSee('secret-detail')
        ->assertDontSee('RuntimeException');

    expect($page->content())->not->toContain('secret-detail')
        ->not->toContain(base_path());
});

it('shows the error page after a visit inside the admin area', function (string $link, string $code) {
    $page = visit(route('admin.test.probe', absolute: false));

    $page->click("[data-test=\"{$link}\"]")
        ->assertSee($code)
        ->assertMissing('#main-menu')
        ->assertMissing('dialog, iframe');

    BrowserAssertions::assertConsoleClean($page);
})->with([
    'forbidden' => ['forbidden-link', 'Помилка 403'],
    'not found' => ['missing-link', 'Помилка 404'],
    'server error' => ['failure-link', 'Помилка 500'],
]);

it('keeps the page and shows a toast when a visit without its own handler meets an expired session', function () {
    $this->withCsrf();

    $page = visit(route('admin.test.probe', absolute: false));

    $this->expireXsrfCookie($page);

    $page->click('[data-test="inertia-patch"]')
        ->assertSee('Сесія застаріла. Повторіть дію.')
        ->assertPathIs('/admin/test/probe')
        ->assertDontSee('Помилка 419');
});

it('keeps the page and shows a toast when the connection is lost', function () {
    $page = visit(route('admin.test.probe', absolute: false));

    $this->goOffline($page);

    $page->click('[data-test="home-link"]')
        ->assertSee("Немає зв'язку з сервером. Перевірте мережу й повторіть дію.")
        ->assertPathIs('/admin/test/probe');

    $this->goOnline($page);

    BrowserAssertions::assertConsoleClean($page);
});
