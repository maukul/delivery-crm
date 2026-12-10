<?php

use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\Region;
use Tests\Fixtures\Models\Shipment;
use Tests\Support\Browser\BrowserAssertions;

const DENIAL_DIALOG = '[role="alertdialog"]';

beforeEach(function () {
    app('translator')->addLines([
        'models.fixture_regions' => 'Регіони',
        'models.fixture_shipments' => 'Відправлення',
    ], 'uk');
});

/**
 * Take the action through its dialog and wait for the dialog to close.
 */
function confirmRowAction(AwaitableWebpage|PendingAwaitablePage $page, Country|Region $record, string $action): void
{
    $page->click("#content tr[data-row-id=\"{$record->getKey()}\"] [data-action=\"{$action}\"]")
        ->assertVisible(DENIAL_DIALOG)
        ->click('[data-dialog-confirm]');

    BrowserAssertions::waitUntil($page, "document.querySelector('".DENIAL_DIALOG."') === null");
}

it('refuses an action with the reason and keeps the record in place', function (Closure $arrange, string $url, string $action, string $reason, Closure $unchanged) {
    $record = $arrange();

    $page = visit($url);

    confirmRowAction($page, $record, $action);

    $page->assertSeeIn('[data-tone="error"]', $reason)
        ->assertVisible("#content tr[data-row-id=\"{$record->getKey()}\"]");

    expect($unchanged($record->fresh()))->toBeTrue();
})->with([
    'active children, moving to the trash from the list' => [
        function () {
            $country = Country::factory()->create(['name' => ['uk' => 'Україна']]);
            Region::factory()->for($country)->count(2)->create();

            return $country;
        },
        '/admin/countries',
        'delete',
        'Запис не можна перемістити в кошик, доки є активні дочірні записи: Регіони — 2.',
        fn (Country $country) => ! $country->trashed(),
    ],
    'the parent in the trash, restoring' => [
        function () {
            $country = Country::factory()->create(['name' => ['uk' => 'Україна']]);
            $region = Region::factory()->for($country)->create();
            $region->delete();
            $country->delete();

            return $region;
        },
        '/admin/regions/trash',
        'restore',
        'Запис не можна відновити, доки батьківський запис «Україна» у кошику. Спершу відновіть його.',
        fn (Region $region) => $region->trashed(),
    ],
    'dependent records, deleting for good' => [
        function () {
            $country = Country::factory()->create(['name' => ['uk' => 'Україна']]);
            Shipment::factory()->count(3)->create(['fixture_country_id' => $country->id]);
            $country->delete();

            return $country;
        },
        '/admin/countries/trash',
        'forceDelete',
        'Запис не можна видалити остаточно, доки на нього посилаються інші записи: Відправлення — 3.',
        fn (Country $country) => $country->trashed(),
    ],
]);

it('names the field and the active record of a duplicate', function () {
    $old = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Стара Україна']]);
    $old->delete();
    $active = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);

    $page = visit('/admin/countries/trash');

    confirmRowAction($page, $old, 'restore');

    $page->assertSeeIn('[data-tone="error"]', "Запис не можна відновити: активний запис #{$active->id} має таке саме значення (код).");
});
