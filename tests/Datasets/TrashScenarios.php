<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Tests\Fixtures\Models\Country;
use Tests\Fixtures\Models\District;
use Tests\Fixtures\Models\Region;
use Tests\Fixtures\Models\Shipment;

/**
 * An entity with the shared trash behavior and the related records its
 * scenarios need. Every trash scenario runs for each such entity.
 */
final readonly class TrashEntity
{
    /**
     * @param  class-string<Model>  $model
     * @param  list<string>  $uniqueFields
     * @param  Closure(array<string, mixed>): Model  $create
     * @param  Closure(Model, int): void  $createChildren
     * @param  Closure(Model): void  $createDependent
     * @param  Closure(Model): Model  $createDuplicate  An active record with the same unique key.
     * @param  (Closure(Model): Model)|null  $parent
     */
    public function __construct(
        public string $resource,
        public string $model,
        public string $childTable,
        public string $dependentTable,
        public array $uniqueFields,
        private Closure $create,
        private Closure $createChildren,
        private Closure $createDependent,
        private Closure $createDuplicate,
        private ?Closure $parent = null,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes = []): Model
    {
        return ($this->create)($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createTrashed(array $attributes = []): Model
    {
        $record = $this->create($attributes);
        $record->delete();

        return $record;
    }

    public function createChildren(Model $record, int $count): void
    {
        ($this->createChildren)($record, $count);
    }

    public function createDependent(Model $record): void
    {
        ($this->createDependent)($record);
    }

    public function createDuplicate(Model $record): Model
    {
        return ($this->createDuplicate)($record);
    }

    public function parentOf(Model $record): Model
    {
        if ($this->parent === null) {
            throw new LogicException("{$this->resource} have no parent.");
        }

        return ($this->parent)($record);
    }

    /**
     * Find the record in any state, or null when it no longer exists.
     */
    public function find(int $id): ?Model
    {
        return $this->model::query()->withoutGlobalScope(SoftDeletingScope::class)->find($id);
    }

    public function url(string $path = ''): string
    {
        return "/admin/{$this->resource}".($path === '' ? '' : "/{$path}");
    }
}

dataset('trash entities', [
    'countries' => fn () => new TrashEntity(
        resource: 'countries',
        model: Country::class,
        childTable: 'fixture_regions',
        dependentTable: 'fixture_shipments',
        uniqueFields: ['code'],
        create: fn (array $attributes) => Country::factory()->create($attributes),
        createChildren: fn (Country $country, int $count) => Region::factory()->for($country)->count($count)->create(),
        createDependent: fn (Country $country) => Shipment::factory()->for($country)->create(),
        createDuplicate: fn (Country $country) => Country::factory()->create(['code' => $country->code]),
    ),
    'regions' => fn () => regionTrashEntity(),
]);

dataset('trash entities with a parent', [
    'regions' => fn () => regionTrashEntity(),
]);

function regionTrashEntity(): TrashEntity
{
    return new TrashEntity(
        resource: 'regions',
        model: Region::class,
        childTable: 'fixture_districts',
        dependentTable: 'fixture_shipments',
        uniqueFields: ['fixture_country_id', 'code'],
        create: fn (array $attributes) => Region::factory()->create($attributes),
        createChildren: fn (Region $region, int $count) => District::factory()->for($region)->count($count)->create(),
        createDependent: fn (Region $region) => Shipment::factory()->forRegion($region)->create(),
        createDuplicate: fn (Region $region) => Region::factory()->create([
            'fixture_country_id' => $region->fixture_country_id,
            'code' => $region->code,
        ]),
        parent: fn (Region $region) => $region->country()->withTrashed()->firstOrFail(),
    );
}
