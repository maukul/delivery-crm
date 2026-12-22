<?php

use App\Actions\Trash\ForceDeleteFromTrash;
use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Http\Controllers\Admin\TrashController;
use App\Models\Concerns\Trashable;
use App\Models\Contracts\HasTrash;
use App\Models\Geo;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\District;
use Tests\Fixtures\Models\Region;

/**
 * Properties a model may declare to configure the trash.
 */
const TRASH_SETTINGS = ['trashChildren', 'trashParents', 'uniqueWhileActive', 'trashParts', 'trashUniqueChecks', 'trashTitleUsing', 'trashTitleParents', 'trashSearchUsing'];

it('configures the trash of an entity with properties only', function (string $model) {
    $trait = new ReflectionClass(Trashable::class);
    $class = new ReflectionClass($model);

    expect($class->implementsInterface(HasTrash::class))->toBeTrue()
        ->and(class_uses($model))->toContain(Trashable::class);

    foreach ($trait->getMethods() as $method) {
        expect($class->getMethod($method->getName())->getFileName())
            ->toBe($method->getFileName(), "{$model} overrides {$method->getName()}()");
    }

    $trashProperties = collect($class->getProperties())
        ->filter(fn (ReflectionProperty $property) => $property->getDeclaringClass()->getName() === $model)
        ->map(fn (ReflectionProperty $property) => $property->getName())
        ->filter(fn (string $name) => str_starts_with($name, 'trash'));

    expect($trashProperties->diff(TRASH_SETTINGS)->all())->toBe([]);
})->with([
    Country::class,
    Region::class,
    District::class,
    Geo\Country::class,
    Geo\Region::class,
    Geo\District::class,
    Geo\Settlement::class,
    Geo\StreetType::class,
    Geo\Street::class,
]);

arch('the trash controller and actions know no concrete model')
    ->expect([TrashController::class, MoveToTrash::class, RestoreFromTrash::class, ForceDeleteFromTrash::class])
    ->not->toUse(['Tests', 'App\Models'])
    ->ignoring('App\Models\Contracts');
