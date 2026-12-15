<?php

use App\Models\Geo\Settlement;
use App\Support\Admin\PermissionChecker;
use Tests\Support\Admin\FakePermissions;

/**
 * Addresses of every lookup, for one settlement with a postal code.
 *
 * @return list<string>
 */
function lookupAddresses(): array
{
    $settlement = Settlement::factory()->withPostalCodes(['07400'])->create(['name' => ['uk' => 'Бровари']]);

    return [
        route('admin.geo.lookup.search', ['kind' => 'settlements', 'q' => 'бров']),
        route('admin.geo.lookup.show', ['kind' => 'settlements', 'id' => $settlement->id]),
        route('admin.geo.lookup.postal-codes', ['code' => '07400']),
        route('admin.geo.lookup.primary-postal-code', $settlement),
    ];
}

it('answers staff without any geography permission', function () {
    $this->app->instance(PermissionChecker::class, new FakePermissions([]));

    foreach (lookupAddresses() as $address) {
        $this->getJson($address)->assertOk();
    }
});

it('is not found outside local environments until staff sign-in exists', function () {
    $addresses = lookupAddresses();
    app()->detectEnvironment(fn () => 'production');

    foreach ($addresses as $address) {
        $this->getJson($address)->assertNotFound();
    }
});
