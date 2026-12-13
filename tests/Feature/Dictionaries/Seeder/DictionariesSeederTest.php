<?php

use App\Enums\ServiceScope;
use App\Models\Activity;
use App\Models\CargoType;
use App\Models\Currency;
use App\Models\DeliveryType;
use App\Models\Service;
use Database\Seeders\Dictionaries\CurrencySeeder;
use Database\Seeders\DictionariesSeeder;

/**
 * How many records of each dictionary exist, the trash included.
 *
 * @return array{services: int, delivery_types: int, cargo_types: int, currencies: int}
 */
function dictionaryCounts(): array
{
    return [
        'services' => Service::withTrashed()->count(),
        'delivery_types' => DeliveryType::withTrashed()->count(),
        'cargo_types' => CargoType::withTrashed()->count(),
        'currencies' => Currency::withTrashed()->count(),
    ];
}

it('fills empty dictionaries with the initial data', function () {
    $this->seed(DictionariesSeeder::class);

    expect(dictionaryCounts())->toBe(['services' => 10, 'delivery_types' => 6, 'cargo_types' => 4, 'currencies' => 3]);

    $currencies = Currency::query()->ordered()->get()->keyBy('code');
    expect($currencies->keys()->all())->toBe(['EUR', 'UAH', 'USD'])
        ->and($currencies['UAH']->rate)->toBe('1.000000')
        ->and($currencies['USD']->rate)->toBe(number_format(CurrencySeeder::USD_RATE, 6, '.', ''))
        ->and($currencies['EUR']->rate)->toBe(number_format(CurrencySeeder::EUR_RATE, 6, '.', ''))
        ->and(CurrencySeeder::USD_RATE)->toBeGreaterThan(0)
        ->and(CurrencySeeder::EUR_RATE)->toBeGreaterThan(0)
        ->and($currencies->every->is_active)->toBeTrue()
        ->and($currencies['USD']->name->toArray())->toBe(['uk' => 'Долар США', 'ru' => 'Доллар США', 'en' => 'US Dollar']);

    $services = Service::query()->with('currency')->orderBy('position')->get();
    expect($services->pluck('code')->all())->toBe([
        'standard', 'express-12', 'express-18', 'express-evening', 'express-saturday',
        'express-city', 'special-service', 'aviation-express', 'auto-express', 'freight',
    ])
        ->and($services->pluck('position')->all())->toBe([10, 20, 30, 40, 50, 60, 70, 80, 90, 100])
        ->and($services->pluck('volumetric_factor')->unique()->all())->toBe(['250.00'])
        ->and($services->firstWhere('code', 'standard')->name->toArray())->toBe(['uk' => 'Стандарт', 'ru' => 'Стандарт', 'en' => 'Standard'])
        ->and($services->firstWhere('code', 'express-city')->name->toArray())->toBe(['uk' => 'Експрес по місту', 'ru' => 'Экспресс по городу', 'en' => 'Intra-City Express']);

    $international = $services->where('scope', ServiceScope::International);
    expect($international->pluck('code')->all())->toBe(['aviation-express', 'freight'])
        ->and($international->pluck('currency.code')->unique()->all())->toBe(['USD'])
        ->and($international->contains->show_in_widget)->toBeFalse()
        ->and($services->where('scope', ServiceScope::Domestic)->pluck('currency.code')->unique()->all())->toBe(['UAH'])
        ->and($services->where('scope', ServiceScope::Domestic)->every->show_in_widget)->toBeTrue();

    app()->setLocale('uk');
    expect(DeliveryType::query()->ordered()->get()->map->optionLabel()->all())->toBe([
        'COD — Накладений платіж',
        'DDT — Доставка шин',
        'DLC — Доставка з описом вкладення',
        'EP — Європалета',
        'PL — Доставка до поштомата',
        'PTR — Доставка особисто в руки',
    ])
        ->and(DeliveryType::query()->where('code', 'EP')->firstOrFail()->name->toArray())->toBe(['uk' => 'Європалета', 'ru' => 'Европаллета', 'en' => 'Euro pallet'])
        ->and(CargoType::query()->ordered()->get()->map->optionLabel()->all())->toBe(['Вантаж', 'Документи', 'Палети', 'Посилки'])
        ->and(CargoType::query()->get()->first(fn (CargoType $type) => $type->name->get('uk') === 'Палети')->name->toArray())->toBe(['uk' => 'Палети', 'ru' => 'Паллеты', 'en' => 'Pallets']);
});

it('adds nothing when filled again', function () {
    $this->seed(DictionariesSeeder::class);
    $counts = dictionaryCounts();

    $this->seed(DictionariesSeeder::class);

    expect(dictionaryCounts())->toBe($counts);
});

it('keeps records an administrator changed or moved to the trash', function () {
    $this->seed(DictionariesSeeder::class);
    Service::query()->where('code', 'standard')->firstOrFail()->update(['name' => ['uk' => 'Стандарт плюс', 'en' => 'Standard plus']]);
    DeliveryType::query()->where('code', 'COD')->firstOrFail()->delete();
    CargoType::query()->get()->first(fn (CargoType $type) => $type->name->get('uk') === 'Палети')->delete();

    $this->seed(DictionariesSeeder::class);

    expect(Service::query()->where('code', 'standard')->firstOrFail()->name->toArray())->toBe(['uk' => 'Стандарт плюс', 'en' => 'Standard plus'])
        ->and(DeliveryType::withTrashed()->where('code', 'COD')->count())->toBe(1)
        ->and(DeliveryType::onlyTrashed()->where('code', 'COD')->exists())->toBeTrue()
        ->and(CargoType::withTrashed()->count())->toBe(4)
        ->and(CargoType::onlyTrashed()->count())->toBe(1);
});

it('skips services whose currency may not be chosen', function () {
    Currency::factory()->create(['code' => 'USD'])->delete();

    $this->seed(DictionariesSeeder::class);

    expect(Service::query()->pluck('code')->all())->not->toContain('aviation-express', 'freight')
        ->and(Service::query()->count())->toBe(8);
});

it('fills the dictionaries with the rest of the local data, logging each record', function () {
    $this->seed();

    expect(dictionaryCounts())->toBe(['services' => 10, 'delivery_types' => 6, 'cargo_types' => 4, 'currencies' => 3])
        ->and(Currency::query()->whereNull('rate_changed_at')->exists())->toBeFalse()
        ->and(Activity::query()->where('subject_type', (new Service)->getMorphClass())->count())->toBe(10);
});
