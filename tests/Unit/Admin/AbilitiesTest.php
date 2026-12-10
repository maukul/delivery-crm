<?php

use App\Support\Admin\Abilities;
use App\Support\Admin\GrantAllPermissions;
use App\Support\Admin\PermissionChecker;
use Tests\Support\Admin\FakePermissions;

it('grants every permission until roles exist', function () {
    expect(app(PermissionChecker::class))->toBeInstanceOf(GrantAllPermissions::class)
        ->and(app(PermissionChecker::class)->allows('countries.restore'))->toBeTrue();
});

it('allows only the permissions a test grants', function () {
    $can = new FakePermissions(['countries.restore']);

    expect($can->allows('countries.restore'))->toBeTrue()
        ->and($can->allows('countries.force-delete'))->toBeFalse();
});

it('turns each action permission into a flag', function () {
    $abilities = Abilities::resolve(new FakePermissions(['countries.restore']), [
        'restore' => 'countries.restore',
        'forceDelete' => 'countries.force-delete',
    ]);

    expect($abilities)->toBe(['restore' => true, 'forceDelete' => false]);
});

it('gives no flags for no actions', function () {
    expect(Abilities::resolve(new GrantAllPermissions, []))->toBe([]);
});
