<?php

use App\Models\Currency;
use App\Models\Service;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Support\Browser\DictionaryWalk;

it('creates, finds, edits, trashes and restores a service', function () {
    Currency::factory()->base()->create();
    Service::factory()->create(['name' => ['uk' => 'Експрес по місту']]);

    DictionaryWalk::walk(
        resource: 'services',
        model: Service::class,
        name: 'Міжнародна посилка',
        fillForm: function (AwaitableWebpage|PendingAwaitablePage $page): void {
            $page->fill('#field-name-uk', 'Міжнародна посилка')
                ->fill('#field-code', 'parcel-world')
                ->click('[role="radio"][value="international"]')
                ->click('#field-currency')
                ->click('[role="option"]:has-text("UAH")');
        },
        search: 'посил',
        renamed: 'Міжнародна посилка плюс',
    );

    expect(Service::query()->where('code', 'parcel-world')->sole())
        ->scope->value->toBe('international')
        ->currency->code->toBe('UAH');
});
