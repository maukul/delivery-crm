<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

/*
 * Laravel retries only the outermost transaction, so these tests leave the
 * one that wraps every test. RefreshDatabase notices that and migrates the
 * database afresh before the next test, so nothing they commit remains.
 */
beforeEach(function () {
    DB::rollBack();
    app()->setLocale('uk');

    $this->country = Country::factory()->create();
    [$this->from, $this->to] = Region::factory()->count(2)->for($this->country)->create()->all();
    $this->district = District::factory()->for($this->from)->create();
    $this->settlement = Settlement::factory()->inDistrict($this->district)->create(['name' => ['uk' => 'Гора']]);
    $this->setUpEntries = (int) Activity::query()->max('id');
});

/**
 * The database breaks a deadlock once, by failing the first query whose SQL
 * starts with the given text.
 */
function deadlockOnceAt(string $sql): void
{
    $failed = false;

    DB::listen(function (QueryExecuted $query) use ($sql, &$failed): void {
        if (! $failed && str_starts_with($query->sql, $sql)) {
            $failed = true;

            throw new PDOException('SQLSTATE[40P01]: Deadlock detected: deadlock detected');
        }
    });
}

/**
 * Events logged since the test was set up.
 *
 * @return list<string>
 */
function loggedEvents(): array
{
    return Activity::query()->where('id', '>', test()->setUpEntries)->orderBy('id')->pluck('event')->all();
}

it('creates a settlement once after a deadlock', function () {
    deadlockOnceAt('insert into "settlement_postal_codes"');

    $this->post('/admin/geo/settlements', [
        'name' => ['uk' => 'Нова'],
        'country_id' => $this->country->id,
        'aliases' => ['Стара'],
        'postal_codes' => [['code' => '07400', 'primary' => true]],
    ])->assertSessionHasNoErrors();

    $settlement = Settlement::query()->where('country_id', $this->country->id)->whereKeyNot($this->settlement->id)->sole();

    expect($settlement->aliases()->pluck('name')->all())->toBe(['Стара'])
        ->and($settlement->postalCodes()->count())->toBe(1)
        ->and(loggedEvents())->toBe(['created']);
});

it('saves the changes of a settlement after a deadlock', function () {
    deadlockOnceAt('update "settlements"');

    $this->put("/admin/geo/settlements/{$this->settlement->id}", [
        'name' => ['uk' => 'Нова'],
        ...$this->settlement->only(['country_id', 'region_id', 'district_id']),
    ])->assertSessionHasNoErrors();

    expect($this->settlement->fresh()->name->get('uk'))->toBe('Нова')
        ->and(loggedEvents())->toBe(['updated']);
});

it('moves a district with its settlements after a deadlock', function () {
    deadlockOnceAt('update "settlements"');

    $this->put("/admin/geo/districts/{$this->district->id}", [
        'name' => ['uk' => 'Новий'],
        'region_id' => $this->to->id,
        'transfer_confirmed' => 1,
    ])->assertSessionHasNoErrors();

    expect($this->district->fresh())->region_id->toBe($this->to->id)
        ->and($this->settlement->fresh())->region_id->toBe($this->to->id)
        ->and(loggedEvents())->toBe(['updated', 'updated']);
});

it('moves a settlement to the trash and back after a deadlock', function () {
    deadlockOnceAt('update "settlements"');
    $this->delete("/admin/geo/settlements/{$this->settlement->id}")->assertRedirect();
    expect($this->settlement->fresh()->trashed())->toBeTrue();

    deadlockOnceAt('update "settlements"');
    $this->patch("/admin/geo/settlements/trash/{$this->settlement->id}/restore")->assertRedirect();

    expect($this->settlement->fresh()->trashed())->toBeFalse()
        ->and(loggedEvents())->toBe(['deleted', 'restored']);
});
