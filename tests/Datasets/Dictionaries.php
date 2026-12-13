<?php

use App\Models\CargoType;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

/**
 * A delivery dictionary with what its shared scenarios need: where its
 * pages are, its model and a valid form for a new record.
 */
final readonly class DictionaryCase
{
    /**
     * @param  class-string<Model>  $model
     * @param  Closure(): array<string, mixed>  $payload  a valid form of a new record; creates the records it refers to
     */
    public function __construct(
        public string $resource,
        public string $model,
        public Closure $payload,
    ) {}

    /**
     * The valid form with another name.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public function form(array $changes = []): array
    {
        return [...($this->payload)(), ...$changes];
    }

    /**
     * The id of the only record of the dictionary, the trashed one too.
     */
    public function soleId(): int
    {
        return (int) $this->model::query()->withTrashed()->sole()->getKey();
    }
}

/**
 * @return array<string, Closure(): DictionaryCase>
 */
function dictionaryCases(): array
{
    return [
        'services' => fn () => new DictionaryCase('services', Service::class, fn () => [
            'name' => ['uk' => 'Експрес 12:00'],
            'code' => 'express-12',
            'scope' => 'domestic',
            'currency_id' => Currency::query()->where('code', 'USD')->value('id') ?? Currency::factory()->create(['code' => 'USD'])->id,
            'volumetric_factor' => '250',
            'show_in_widget' => false,
            'position' => 10,
        ]),
        'delivery types' => fn () => new DictionaryCase('delivery-types', DeliveryType::class, fn () => [
            'name' => ['uk' => 'Накладений платіж'],
            'code' => 'COD',
        ]),
        'cargo types' => fn () => new DictionaryCase('cargo-types', CargoType::class, fn () => [
            'name' => ['uk' => 'Документи'],
        ]),
        'currencies' => fn () => new DictionaryCase('currencies', Currency::class, fn () => [
            'name' => ['uk' => 'Євро'],
            'code' => 'EUR',
            'rate' => '44.5',
            'is_active' => true,
        ]),
    ];
}

dataset('dictionaries', dictionaryCases());

dataset('dictionaries with a code', array_diff_key(dictionaryCases(), ['cargo types' => true]));

dataset('locked codes', [
    'services' => fn () => [Service::class, 'services', 'standard', 'standard-new'],
    'delivery types' => fn () => [DeliveryType::class, 'delivery-types', 'COD', 'PL'],
    'currencies' => fn () => [Currency::class, 'currencies', 'USD', 'EUR'],
]);
