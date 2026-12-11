<?php

use App\Actions\Geo\SaveSettlement;
use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Models\Activity;
use App\Models\Geo\Country;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * @return Collection<int, Activity>
 */
function settlementLog(Settlement $settlement): Collection
{
    return Activity::query()
        ->where('subject_type', $settlement->getMorphClass())
        ->where('subject_id', $settlement->id)
        ->orderBy('id')
        ->get();
}

function createLoggedSettlement(): Settlement
{
    return app(SaveSettlement::class)->handle(null, [
        'country_id' => Country::factory()->create()->id,
        'name' => ['uk' => 'Бровари'],
    ], ['Броварі'], [['code' => '07400']]);
}

it('logs a new settlement with its parts in one entry', function () {
    $settlement = createLoggedSettlement();
    $log = settlementLog($settlement);

    expect($log)->toHaveCount(1)
        ->and($log[0]->event)->toBe('created')
        ->and($log[0]->attribute_changes->get('attributes'))->toMatchArray([
            'aliases' => ['Броварі'],
            'postal_codes' => ['07400'],
            'primary_postal_code' => '07400',
        ]);
});

it('logs a change of fields and parts in one entry', function () {
    $settlement = createLoggedSettlement();

    app(SaveSettlement::class)->handle($settlement, ['name' => ['uk' => 'Бровари-2']], ['Броварі', 'Бровари-місто'], [['code' => '07400']]);

    $update = settlementLog($settlement)->where('event', 'updated');

    expect($update)->toHaveCount(1)
        ->and($update->first()->attribute_changes->get('old'))->toMatchArray(['aliases' => ['Броварі']])
        ->and($update->first()->attribute_changes->get('attributes'))->toMatchArray([
            'name' => ['uk' => 'Бровари-2'],
            'aliases' => ['Броварі', 'Бровари-місто'],
        ])
        ->and($update->first()->attribute_changes->get('attributes'))->not->toHaveKey('postal_codes');
});

it('logs a change of parts alone as one update', function () {
    $settlement = createLoggedSettlement();

    app(SaveSettlement::class)->handle($settlement, [], ['Броварі'], [['code' => '07400'], ['code' => '07401', 'primary' => true]]);

    $update = settlementLog($settlement)->where('event', 'updated');

    expect($update)->toHaveCount(1)
        ->and($update->first()->attribute_changes->get('old'))->toBe(['postal_codes' => ['07400'], 'primary_postal_code' => '07400'])
        ->and($update->first()->attribute_changes->get('attributes'))->toBe(['postal_codes' => ['07400', '07401'], 'primary_postal_code' => '07401']);
});

it('logs nothing when the form is saved without changes', function () {
    $settlement = createLoggedSettlement();

    app(SaveSettlement::class)->handle($settlement->fresh(), ['name' => ['uk' => 'Бровари']], [' Броварі ', 'броварі'], [['code' => ' 07400']]);

    expect(settlementLog($settlement)->where('event', 'updated'))->toHaveCount(0);
});

it('logs every change of a settlement with its author', function () {
    $author = User::factory()->create();
    $this->actingAs($author);
    $settlement = createLoggedSettlement();
    $region = Region::factory()->for($settlement->country)->create();

    app(SaveSettlement::class)->handle($settlement, ['region_id' => $region->id], ['Броварі'], [['code' => '07400']]);
    app(SaveSettlement::class)->handle($settlement, [], ['Броварі', 'Бровари-місто'], [['code' => '07400']]);
    app(MoveToTrash::class)->handle(Settlement::class, $settlement->id);
    app(RestoreFromTrash::class)->handle(Settlement::class, $settlement->id);

    $log = settlementLog($settlement);

    expect($log->pluck('event')->all())->toBe(['created', 'updated', 'updated', 'deleted', 'restored'])
        ->and($log->pluck('causer_id')->unique()->all())->toBe([$author->id])
        ->and($log[1]->attribute_changes->get('attributes'))->toBe(['region_id' => $region->id])
        ->and($log[2]->attribute_changes->get('attributes'))->toBe(['aliases' => ['Броварі', 'Бровари-місто']]);
});
