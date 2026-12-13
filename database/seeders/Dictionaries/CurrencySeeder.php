<?php

namespace Database\Seeders\Dictionaries;

use App\Models\Currency;
use Illuminate\Database\Seeder;

/**
 * The hryvnia, the US dollar and the euro.
 *
 * A currency whose code exists, active or in the trash, is left as it is.
 */
class CurrencySeeder extends Seeder
{
    /**
     * Official rate of the National Bank of Ukraine on 13.12.2026, in hryvnias for one dollar.
     */
    public const float USD_RATE = 45.2543;

    /**
     * Official rate of the National Bank of Ukraine on 13.12.2026, in hryvnias for one euro.
     */
    public const float EUR_RATE = 49.1597;

    public function run(): void
    {
        foreach ($this->currencies() as $currency) {
            Currency::withTrashed()->firstOrCreate(['code' => $currency['code']], $currency);
        }
    }

    /**
     * @return list<array{code: string, name: array<string, string>, rate: float, is_active: bool}>
     */
    private function currencies(): array
    {
        return [
            ['code' => Currency::BASE, 'name' => ['uk' => 'Гривня', 'ru' => 'Гривна', 'en' => 'Hryvnia'], 'rate' => 1.0, 'is_active' => true],
            ['code' => 'USD', 'name' => ['uk' => 'Долар США', 'ru' => 'Доллар США', 'en' => 'US Dollar'], 'rate' => self::USD_RATE, 'is_active' => true],
            ['code' => 'EUR', 'name' => ['uk' => 'Євро', 'ru' => 'Евро', 'en' => 'Euro'], 'rate' => self::EUR_RATE, 'is_active' => true],
        ];
    }
}
