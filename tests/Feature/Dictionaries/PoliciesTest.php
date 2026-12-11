<?php

use App\Models\CargoType;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;
use App\Support\Admin\PermissionChecker;
use Illuminate\Support\Facades\Gate;
use Tests\Support\Admin\FakePermissions;

dataset('dictionaries', [
    'services' => [Service::class, 'services'],
    'delivery types' => [DeliveryType::class, 'delivery-types'],
    'cargo types' => [CargoType::class, 'cargo-types'],
    'currencies' => [Currency::class, 'currencies'],
]);

it('allows each action only with its permission', function (string $model, string $resource) {
    $record = $model::factory()->create();

    foreach (['viewAny' => 'view', 'create' => 'create', 'update' => 'update'] as $ability => $permission) {
        $this->app->instance(PermissionChecker::class, new FakePermissions(["{$resource}.{$permission}"]));
        $arguments = $ability === 'update' ? $record : $model;

        expect(Gate::allows($ability, $arguments))->toBeTrue("{$ability} with {$resource}.{$permission}");

        $this->app->instance(PermissionChecker::class, new FakePermissions([]));

        expect(Gate::allows($ability, $arguments))->toBeFalse("{$ability} without {$resource}.{$permission}");
    }
})->with('dictionaries');

it('asks the permissions for a visitor without an account', function (string $model, string $resource) {
    $this->app->instance(PermissionChecker::class, new FakePermissions(["{$resource}.view"]));

    expect(Gate::forUser(null)->allows('viewAny', $model))->toBeTrue()
        ->and(Gate::forUser(null)->allows('create', $model))->toBeFalse();
})->with('dictionaries');
