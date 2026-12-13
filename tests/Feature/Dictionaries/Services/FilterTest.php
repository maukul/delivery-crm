<?php

use App\Models\Currency;
use App\Models\Service;
use Inertia\Testing\AssertableInertia as Assert;

it('filters services by scope, currency and the widget', function () {
    $uah = Currency::factory()->base()->create();
    $usd = Currency::factory()->create(['code' => 'USD']);
    Service::factory()->domestic()->inWidget()->create(['code' => 'service-a', 'currency_id' => $uah->id, 'position' => 10]);
    Service::factory()->international()->create(['code' => 'service-b', 'currency_id' => $usd->id, 'position' => 20]);

    $codes = fn (string $query): array => $this->get("/admin/services?{$query}")->viewData('page')['props']['items']['data'];

    expect(array_column($codes('filter[scope]=international'), 'code'))->toBe(['service-b'])
        ->and(array_column($codes("filter[currency]={$uah->id}"), 'code'))->toBe(['service-a'])
        ->and(array_column($codes('filter[widget]=1'), 'code'))->toBe(['service-a'])
        ->and(array_column($codes('filter[widget]=0'), 'code'))->toBe(['service-b'])
        ->and(array_column($codes('filter[scope]=local'), 'code'))->toBe(['service-a', 'service-b']);
});

it('offers every currency outside the trash in the currency filter', function () {
    Currency::factory()->create(['code' => 'USD']);
    Currency::factory()->inactive()->create(['code' => 'EUR']);
    Currency::factory()->create(['code' => 'GBP'])->delete();

    $this->get('/admin/services')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dictionaries/Services/Index', false)
            ->where('filters.currencies', fn ($options) => collect($options)->pluck('label')->all() === ['EUR', 'USD'])
            ->where('filters.scopes', [
                ['value' => 'domestic', 'label' => 'Внутрішня'],
                ['value' => 'international', 'label' => 'Міжнародна'],
            ]));
});
