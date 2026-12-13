<?php

namespace Database\Seeders;

use Database\Seeders\Dictionaries\CargoTypeSeeder;
use Database\Seeders\Dictionaries\CurrencySeeder;
use Database\Seeders\Dictionaries\DeliveryTypeSeeder;
use Database\Seeders\Dictionaries\ServiceSeeder;
use Illuminate\Database\Seeder;

/**
 * Initial dictionary data, safe to run in any environment and more than once:
 * records that already exist, active or in the trash, are left as they are.
 *
 * Model events stay on, so every created record is in the change log.
 */
class DictionariesSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CurrencySeeder::class,
            ServiceSeeder::class,
            DeliveryTypeSeeder::class,
            CargoTypeSeeder::class,
        ]);
    }
}
