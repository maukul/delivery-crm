<?php

namespace Database\Seeders\Dictionaries;

use App\Models\DeliveryType;
use Illuminate\Database\Seeder;

/**
 * Extra delivery conditions a waybill may name.
 *
 * A type whose code exists, active or in the trash, is left as it is.
 */
class DeliveryTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->deliveryTypes() as $code => $name) {
            DeliveryType::withTrashed()->firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function deliveryTypes(): array
    {
        return [
            'PL' => ['uk' => 'Доставка до поштомата', 'ru' => 'Доставка до почтомата', 'en' => 'Parcel locker delivery'],
            'COD' => ['uk' => 'Накладений платіж', 'ru' => 'Наложенный платёж', 'en' => 'Cash on delivery'],
            'EP' => ['uk' => 'Європалета', 'ru' => 'Европаллета', 'en' => 'Euro pallet'],
            'PTR' => ['uk' => 'Доставка особисто в руки', 'ru' => 'Доставка лично в руки', 'en' => 'Personal delivery'],
            'DLC' => ['uk' => 'Доставка з описом вкладення', 'ru' => 'Доставка с описью вложения', 'en' => 'Delivery with inventory'],
            'DDT' => ['uk' => 'Доставка шин', 'ru' => 'Доставка шин', 'en' => 'Tyre delivery'],
        ];
    }
}
