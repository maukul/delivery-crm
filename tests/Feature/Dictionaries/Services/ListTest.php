<?php

use App\Models\Currency;
use App\Models\Service;
use Inertia\Testing\AssertableInertia as Assert;

it('lists services by position with every column', function () {
    $uah = Currency::factory()->base()->create();
    $usd = Currency::factory()->create(['code' => 'USD']);
    Service::factory()->international()->create(['code' => 'aviation-express', 'name' => ['uk' => 'Авіа Експрес', 'en' => 'Air Express'], 'currency_id' => $usd->id, 'position' => 80]);
    $standard = Service::factory()->domestic()->inWidget()->create(['code' => 'standard', 'name' => ['uk' => 'Стандарт', 'en' => 'Standard'], 'currency_id' => $uah->id, 'volumetric_factor' => 250, 'position' => 10]);

    $this->get('/admin/services')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Index', false)
            ->where('title', 'Послуги')
            ->where('items.data.0', [
                'id' => $standard->id,
                'name' => 'Стандарт',
                'code' => 'standard',
                'scope' => 'Внутрішня',
                'currencyCode' => 'UAH',
                'volumetricFactor' => 250,
                'showInWidget' => true,
                'position' => 10,
                'editUrl' => route('admin.services.edit', $standard),
                'destroyUrl' => route('admin.services.destroy', $standard->id),
            ])
            ->where('items.data.1.code', 'aviation-express'));

    $this->withSession(['locale' => 'en'])
        ->get('/admin/services')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Index', false)
            ->where('items.data.0.name', 'Standard')
            ->where('items.data.1.name', 'Air Express'));
});

it('shows the name in the interface language with the Ukrainian one as fallback', function () {
    Service::factory()->create(['name' => ['uk' => 'Стандарт', 'en' => 'Standard']]);

    $this->withSession(['locale' => 'ru'])
        ->get('/admin/services')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Index', false)
            ->where('items.data.0.name', 'Стандарт'));
});
