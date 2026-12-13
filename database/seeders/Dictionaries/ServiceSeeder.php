<?php

namespace Database\Seeders\Dictionaries;

use App\Enums\ServiceScope;
use App\Models\Currency;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * The services the company sells, in list order.
 *
 * A service whose code exists, active or in the trash, is left as it is.
 * A service whose currency is missing, inactive or in the trash is skipped
 * with a warning, since a service needs a currency that may be chosen.
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $currencies = Currency::selectableQuery()->pluck('id', 'code');

        foreach ($this->services() as $index => $service) {
            if (Service::withTrashed()->where('code', $service['code'])->exists()) {
                continue;
            }

            $currencyId = $currencies[$service['currency']] ?? null;

            if ($currencyId === null) {
                $this->command?->warn("Service {$service['code']} skipped: currency {$service['currency']} is not available.");

                continue;
            }

            Service::create([
                'code' => $service['code'],
                'name' => $service['name'],
                'scope' => $service['scope'],
                'currency_id' => $currencyId,
                'volumetric_factor' => Service::DEFAULT_VOLUMETRIC_FACTOR,
                'show_in_widget' => $service['widget'],
                'position' => ($index + 1) * Service::POSITION_STEP,
            ]);
        }
    }

    /**
     * @return list<array{code: string, name: array<string, string>, scope: ServiceScope, currency: string, widget: bool}>
     */
    private function services(): array
    {
        $domestic = ServiceScope::Domestic;
        $international = ServiceScope::International;

        return [
            ['code' => 'standard', 'name' => ['uk' => 'Стандарт', 'ru' => 'Стандарт', 'en' => 'Standard'], 'scope' => $domestic, 'currency' => 'UAH', 'widget' => true],
            ['code' => 'express-12', 'name' => ['uk' => 'Експрес 12:00', 'ru' => 'Экспресс 12:00', 'en' => '12:00 Express'], 'scope' => $domestic, 'currency' => 'UAH', 'widget' => true],
            ['code' => 'express-18', 'name' => ['uk' => 'Експрес 18:00', 'ru' => 'Экспресс 18:00', 'en' => '18:00 Express'], 'scope' => $domestic, 'currency' => 'UAH', 'widget' => true],
            ['code' => 'express-evening', 'name' => ['uk' => 'Експрес Вечірній', 'ru' => 'Экспресс Вечерний', 'en' => 'Evening Express'], 'scope' => $domestic, 'currency' => 'UAH', 'widget' => true],
            ['code' => 'express-saturday', 'name' => ['uk' => 'Експрес Суботній', 'ru' => 'Экспресс Субботний', 'en' => 'Saturday Express'], 'scope' => $domestic, 'currency' => 'UAH', 'widget' => true],
            ['code' => Service::CODE_INTRA_CITY, 'name' => ['uk' => 'Експрес по місту', 'ru' => 'Экспресс по городу', 'en' => 'Intra-City Express'], 'scope' => $domestic, 'currency' => 'UAH', 'widget' => true],
            ['code' => 'special-service', 'name' => ['uk' => 'Спеціальний сервіс', 'ru' => 'Специальный сервис', 'en' => 'Special Service'], 'scope' => $domestic, 'currency' => 'UAH', 'widget' => true],
            ['code' => 'aviation-express', 'name' => ['uk' => 'Авіа Експрес', 'ru' => 'Авиа Экспресс', 'en' => 'Air Express'], 'scope' => $international, 'currency' => 'USD', 'widget' => false],
            ['code' => 'auto-express', 'name' => ['uk' => 'Авто Експрес', 'ru' => 'Авто Экспресс', 'en' => 'Road Express'], 'scope' => $domestic, 'currency' => 'UAH', 'widget' => true],
            ['code' => 'freight', 'name' => ['uk' => 'Фрахт', 'ru' => 'Фрахт', 'en' => 'Freight'], 'scope' => $international, 'currency' => 'USD', 'widget' => false],
        ];
    }
}
