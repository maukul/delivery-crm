<?php

use App\Models\DeliveryType;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Support\Browser\DictionaryWalk;

it('creates, finds, edits, trashes and restores a delivery type', function () {
    DeliveryType::factory()->create(['code' => 'DD', 'name' => ['uk' => 'Від дверей до дверей']]);

    DictionaryWalk::walk(
        resource: 'delivery-types',
        model: DeliveryType::class,
        name: 'Накладений платіж',
        fillForm: function (AwaitableWebpage|PendingAwaitablePage $page): void {
            $page->fill('#field-name-uk', 'Накладений платіж')
                ->fill('#field-code', 'COD');
        },
        search: 'платіж',
        renamed: 'Післяплата',
    );

    expect(DeliveryType::query()->where('code', 'COD')->exists())->toBeTrue();
});
