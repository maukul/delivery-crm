<?php

use App\Models\CargoType;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Tests\Support\Browser\DictionaryWalk;

it('creates, finds, edits, trashes and restores a cargo type', function () {
    CargoType::factory()->create(['name' => ['uk' => 'Документи']]);

    DictionaryWalk::walk(
        resource: 'cargo-types',
        model: CargoType::class,
        name: 'Крихкий вантаж',
        fillForm: function (AwaitableWebpage|PendingAwaitablePage $page): void {
            $page->fill('#field-name-uk', 'Крихкий вантаж');
        },
        search: 'крих',
        renamed: 'Крихкий вантаж і скло',
        hasCode: false,
    );
});
