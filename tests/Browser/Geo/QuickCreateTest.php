<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Support\Admin\PermissionChecker;
use App\Support\Geo\GeoAbilities;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Support\Admin\FakePermissions;
use Tests\Support\Browser\BrowserAssertions;

const QUICK_CREATE_DEMO = '/admin/test/geo-lookup-demo';

const QUICK_CREATE_DIALOG = '[role="dialog"]';

beforeEach(function () {
    $this->country = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    $this->region = Region::factory()->for($this->country)->create(['name' => ['uk' => 'Київська']]);
    $this->district = District::factory()->for($this->region)->create(['name' => ['uk' => 'Бориспільський']]);
});

/**
 * Choose the country, the region and the district in the form.
 */
function choosePlace(AwaitableWebpage|PendingAwaitablePage $page): void
{
    $page->type('#field-country', 'укра')
        ->click('[role="option"]:has-text("Україна (UA)")')
        ->type('#field-region', 'ки')
        ->click('[role="option"]:has-text("Київська")')
        ->type('#field-district', 'бори')
        ->click('[role="option"]:has-text("Бориспільський (Київська)")');
}

it('adds a missing settlement and chooses it', function () {
    $page = visit(QUICK_CREATE_DEMO);
    choosePlace($page);

    $page->type('#field-settlement', 'Нове Село')
        ->click('[data-test="add-settlement"]')
        ->assertVisible(QUICK_CREATE_DIALOG)
        ->assertValue('#quick-settlement-name', 'Нове Село')
        ->assertValue('#quick-settlement-country_id', 'Україна (UA)')
        ->assertValue('#quick-settlement-region_id', 'Київська')
        ->assertValue('#quick-settlement-district_id', 'Бориспільський (Київська)')
        ->type('#quick-settlement-postal_code', '0749')
        ->click('[data-dialog-confirm]')
        ->assertSeeIn(QUICK_CREATE_DIALOG, 'Поштовий індекс України — 5 цифр.');

    expect($page->script('document.activeElement.id'))->toBe('quick-settlement-postal_code');

    $page->clear('#quick-settlement-postal_code')
        ->type('#quick-settlement-postal_code', '07499')
        ->click('[data-dialog-confirm]')
        ->assertMissing(QUICK_CREATE_DIALOG)
        ->assertValue('#field-settlement', 'Нове Село (Бориспільський, Київська)');

    $settlement = Settlement::query()->sole();
    expect($settlement->district_id)->toBe($this->district->id)
        ->and($settlement->postalCodes()->pluck('code')->all())->toBe(['07499'])
        ->and($page->script('document.activeElement.id'))->toBe('field-settlement');
});

it('offers the settlement that already exists', function () {
    Settlement::factory()->inDistrict($this->district)->create(['name' => ['uk' => 'Гора']]);

    $page = visit(QUICK_CREATE_DEMO);
    choosePlace($page);

    $page->type('#field-settlement', 'Горка')
        ->click('[data-test="add-settlement"]')
        ->clear('#quick-settlement-name')
        ->type('#quick-settlement-name', 'гора')
        ->click('[data-dialog-confirm]')
        ->assertSeeIn(QUICK_CREATE_DIALOG, 'Такий населений пункт уже є: Гора (Бориспільський, Київська).');
    expect($page->script('document.activeElement.hasAttribute("data-quick-choose")'))->toBeTrue();

    $page->click('[data-quick-choose]')
        ->assertMissing(QUICK_CREATE_DIALOG)
        ->assertValue('#field-settlement', 'Гора (Бориспільський, Київська)');

    expect(Settlement::query()->count())->toBe(1);
});

it('opens with the keyboard and returns to the field on cancel', function () {
    $page = visit(QUICK_CREATE_DEMO);

    $page->type('#field-settlement', 'Нове Село')
        ->assertVisible('[data-test="add-settlement"]')
        ->keys('#field-settlement', 'ArrowDown');
    expect($page->script('document.activeElement.dataset.test'))->toBe('add-settlement');

    $page->keys('[data-test="add-settlement"]', 'Enter')
        ->assertValue('#quick-settlement-name', 'Нове Село')
        ->keys('#quick-settlement-name', 'Escape')
        ->assertMissing(QUICK_CREATE_DIALOG)
        ->assertValue('#field-settlement', '');
    expect($page->script('document.activeElement.id'))->toBe('field-settlement');

    BrowserAssertions::assertConsoleClean($page);
});

it('leaves the action with the keyboard as the field itself', function (string $key, string $focused) {
    $page = visit(QUICK_CREATE_DEMO);

    $page->type('#field-settlement', 'Нове Село')
        ->assertVisible('[data-test="add-settlement"]')
        ->keys('#field-settlement', 'ArrowDown')
        ->keys('[data-test="add-settlement"]', $key);

    expect($page->script('document.activeElement.id'))->toBe($focused);
})->with([
    'Tab' => ['Tab', 'field-note'],
    'Shift+Tab' => ['Shift+Tab', 'field-settlement'],
    'arrow up' => ['ArrowUp', 'field-settlement'],
    'Esc' => ['Escape', 'field-settlement'],
]);

it('keeps the values it sent until the answer comes, and says when it is refused', function () {
    $page = visit(QUICK_CREATE_DEMO);

    $page->type('#field-settlement', 'Нове Село')->click('[data-test="add-settlement"]')->assertVisible(QUICK_CREATE_DIALOG);
    $page->script('(() => { window.fetch = () => new Promise((resolve) => { window.answerWith = (status) => resolve(new Response("{}", { status })); }); })()');

    $page->keys('#quick-settlement-name', 'Enter')
        ->assertDisabled('#quick-settlement-name')
        ->assertDisabled('#quick-settlement-country_id')
        ->assertDisabled('#quick-settlement-postal_code');
    expect($page->script('document.activeElement.hasAttribute("data-dialog-confirm")'))->toBeTrue();

    $page->script('window.answerWith(403)');
    $page->assertSeeIn(QUICK_CREATE_DIALOG, 'У вас немає права додавати населені пункти.')
        ->assertEnabled('#quick-settlement-name')
        ->assertValue('#quick-settlement-name', 'Нове Село');
});

it('does not offer to add a settlement without the permission', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions(array_values(array_diff(GeoAbilities::all(), [GeoAbilities::QUICK_CREATE]))));

    visit(QUICK_CREATE_DEMO)
        ->type('#field-settlement', 'Нове Село')
        ->assertSee('Нічого не знайдено')
        ->assertMissing('[data-test="add-settlement"]');
});
