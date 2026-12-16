<?php

use App\Actions\Geo\SaveSettlement;
use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Models\Geo\Country;
use App\Models\Geo\Region;
use App\Models\User;
use App\Support\Admin\ActivityPresenter;

beforeEach(fn () => app()->setLocale('uk'));

/**
 * The fields of a region as its page shows them.
 */
function presentRegion(Region $region): array
{
    return ActivityPresenter::for(
        $region,
        ['name' => 'ui.geo.regions.fields.name', 'country_id' => 'ui.geo.regions.fields.country_id'],
        ['country_id' => Country::class],
    );
}

it('lists the events newest first with the author or the system', function () {
    $region = Region::factory()->create(['name' => ['uk' => 'Київська']]);

    $this->actingAs(User::factory()->create(['name' => 'Олена Коваль']));
    $region->update(['name' => ['uk' => 'Київська область']]);
    app(MoveToTrash::class)->handle(Region::class, $region->id);
    app(RestoreFromTrash::class)->handle(Region::class, $region->id);

    $events = presentRegion($region->fresh());

    expect(array_column($events, 'event'))->toBe(['restored', 'deleted', 'updated', 'created'])
        ->and(array_column($events, 'author'))->toBe(['Олена Коваль', 'Олена Коваль', 'Олена Коваль', 'система'])
        ->and($events[0]['changes'])->toBe([])
        ->and($events[0]['at'])->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/');
});

it('shows each changed field before and after in the interface language', function () {
    $region = Region::factory()->create(['name' => ['uk' => 'Київська', 'en' => 'Kyiv']]);
    $region->update(['name' => ['uk' => 'Київська область']]);
    app()->setLocale('en');

    $update = presentRegion($region)[0];

    expect($update['event'])->toBe('updated')
        ->and($update['author'])->toBe('system')
        ->and($update['changes'])->toBe([
            ['field' => 'Name', 'old' => 'Kyiv', 'new' => 'Київська область'],
        ]);
});

it('names a referenced record by its label, also from the trash', function () {
    $ukraine = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    $poland = Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща']]);
    $region = Region::factory()->for($ukraine)->create(['name' => ['uk' => 'Київська']]);
    $region->update(['country_id' => $poland->id]);
    $ukraine->delete();

    $events = presentRegion($region);

    expect($events[0]['changes'])->toBe([['field' => 'Країна', 'old' => 'Україна (UA)', 'new' => 'Польща (PL)']])
        ->and($events[1]['changes'])->toBe([
            ['field' => 'Назва', 'old' => null, 'new' => 'Київська'],
            ['field' => 'Країна', 'old' => null, 'new' => 'Україна (UA)'],
        ]);
});

it('shows the parts of a settlement as lists', function () {
    $settlement = app(SaveSettlement::class)->handle(null, [
        'country_id' => Country::factory()->create()->id,
        'name' => ['uk' => 'Бровари'],
    ], ['Броварі'], [['code' => '07400']]);
    app(SaveSettlement::class)->handle($settlement, [], ['Броварі', 'Бровари-місто'], [['code' => '07400'], ['code' => '07401', 'primary' => true]]);

    $update = ActivityPresenter::for($settlement, [
        'aliases' => 'ui.geo.history.aliases',
        'postal_codes' => 'ui.geo.history.postal_codes',
        'primary_postal_code' => 'ui.geo.history.primary_postal_code',
    ])[0];

    expect($update['changes'])->toBe([
        ['field' => 'Альтернативні назви', 'old' => 'Броварі', 'new' => 'Броварі, Бровари-місто'],
        ['field' => 'Поштові індекси', 'old' => '07400', 'new' => '07400, 07401'],
        ['field' => 'Основний індекс', 'old' => '07400', 'new' => '07401'],
    ]);
});

it('leaves out fields the page does not show', function () {
    $region = Region::factory()->create();
    $region->update(['name' => ['uk' => 'Інша назва']]);

    $events = ActivityPresenter::for($region, ['country_id' => 'ui.geo.regions.fields.country_id'], ['country_id' => Country::class]);

    expect($events[0]['event'])->toBe('updated')
        ->and($events[0]['changes'])->toBe([]);
});

it('shows only the events of the record', function () {
    $region = Region::factory()->create();
    Region::factory()->create();

    expect(presentRegion($region))->toHaveCount(1);
});
