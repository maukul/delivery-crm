<?php

use App\Actions\Geo\TransferChildren;
use App\Models\Activity;
use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\User;
use App\Support\Geo\CountryLock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Support\SessionKey;

beforeEach(fn () => app()->setLocale('uk'));

/**
 * The transfer example: Brovary district of Kyiv region with 40
 * settlements, 3 of them in the trash, and Chernihiv region next to it.
 *
 * @return array{ukraine: Country, kyiv: Region, chernihiv: Region, brovary: District}
 */
function transferExample(): array
{
    $ukraine = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    $kyiv = Region::factory()->for($ukraine)->create(['name' => ['uk' => 'Київська']]);
    $chernihiv = Region::factory()->for($ukraine)->create(['name' => ['uk' => 'Чернігівська']]);
    $brovary = District::factory()->for($kyiv)->create(['name' => ['uk' => 'Броварський']]);
    Settlement::factory()->count(40)->inDistrict($brovary)->create();
    Settlement::query()->where('district_id', $brovary->id)->limit(3)->get()->each->delete();

    return compact('ukraine', 'kyiv', 'chernihiv', 'brovary');
}

/**
 * Move the record the way the controllers do: one transaction, countries
 * locked, confirm, save, apply.
 *
 * @param  array<string, int|null>  $newParent
 * @return array<string, int>
 */
function transferRecord(Model $record, array $newParent, ?int $confirmed, string $field): array
{
    return DB::transaction(function () use ($record, $newParent, $confirmed, $field): array {
        $countries = array_filter([$record->getAttribute('country_id'), $newParent['country_id'] ?? null]);
        CountryLock::forCountries(...array_map('intval', $countries));
        $transfer = app(TransferChildren::class);
        $moved = $transfer->confirm($record, $newParent, $confirmed, $field);
        $record->update($newParent);
        $transfer->apply($record, $newParent);

        return $moved;
    });
}

it('previews what moves along with a region, a district and a settlement', function () {
    $example = transferExample();
    $settlement = Settlement::factory()->inRegion($example['kyiv'])->create();
    Street::factory()->count(2)->for($settlement)->create();
    $poland = Country::factory()->create();
    $transfer = app(TransferChildren::class);

    expect($transfer->preview($example['kyiv'], ['country_id' => $poland->id]))->toBe(['districts' => 1, 'settlements' => 41])
        ->and($transfer->preview($example['brovary'], ['region_id' => $example['chernihiv']->id]))->toBe(['settlements' => 40])
        ->and($transfer->preview($settlement, ['country_id' => $settlement->country_id, 'region_id' => $example['chernihiv']->id, 'district_id' => null]))->toBe(['streets' => 2])
        ->and($transfer->preview($example['brovary'], ['region_id' => $example['kyiv']->id]))->toBe([]);
});

it('changes nothing until the move is confirmed with the current count', function (?int $confirmed) {
    $example = transferExample();

    try {
        transferRecord($example['brovary'], ['region_id' => $example['chernihiv']->id], $confirmed, 'region_id');
        $this->fail('The move went through without confirmation.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['transfer'][0])->toBe('Разом із записом буде перенесено: населені пункти — 40. Перенести?');
    }

    expect($example['brovary']->fresh()->region_id)->toBe($example['kyiv']->id)
        ->and(Settlement::withTrashed()->where('region_id', $example['chernihiv']->id)->count())->toBe(0);
})->with(['not confirmed' => [null], 'confirmed another count' => [39]]);

it('moves all settlements of a district, the trash included, once confirmed', function () {
    $example = transferExample();

    $moved = transferRecord($example['brovary'], ['region_id' => $example['chernihiv']->id], 40, 'region_id');

    expect($moved)->toBe(['settlements' => 40])
        ->and(TransferChildren::describe($moved))->toBe('населені пункти — 40')
        ->and(Settlement::withTrashed()->where('district_id', $example['brovary']->id)->pluck('region_id')->unique()->all())->toBe([$example['chernihiv']->id])
        ->and(Settlement::withTrashed()->where('district_id', $example['brovary']->id)->pluck('country_id')->unique()->all())->toBe([$example['ukraine']->id]);
});

it('moves a region to another country with its districts and settlements', function () {
    $example = transferExample();
    $poland = Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща']]);
    $own = Settlement::factory()->inRegion($example['kyiv'])->create();

    transferRecord($example['kyiv'], ['country_id' => $poland->id], 42, 'country_id');

    expect($example['brovary']->fresh()->region_id)->toBe($example['kyiv']->id)
        ->and($own->fresh()->country_id)->toBe($poland->id)
        ->and(Settlement::withTrashed()->where('region_id', $example['kyiv']->id)->pluck('country_id')->unique()->all())->toBe([$poland->id]);
});

it('rejects a move that would duplicate a settlement and names both', function () {
    $example = transferExample();
    Settlement::factory()->inRegion($example['chernihiv'])->create(['name' => ['uk' => 'Гора']]);
    Settlement::factory()->inDistrict($example['brovary'])->create(['name' => ['uk' => 'Гора']]);

    try {
        transferRecord($example['brovary'], ['region_id' => $example['chernihiv']->id], 41, 'region_id');
        $this->fail('The conflicting move went through.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['region_id'][0])->toContain('Гора (Броварський, Київська) — Гора (Чернігівська)');
    }

    expect($example['brovary']->fresh()->region_id)->toBe($example['kyiv']->id)
        ->and(Settlement::withTrashed()->where('region_id', $example['chernihiv']->id)->count())->toBe(1);
});

it('logs the new region of every moved settlement with the author', function () {
    $example = transferExample();
    $author = User::factory()->create();
    $this->actingAs($author);
    $settlement = Settlement::query()->where('district_id', $example['brovary']->id)->firstOrFail();

    transferRecord($example['brovary'], ['region_id' => $example['chernihiv']->id], 40, 'region_id');

    $entry = Activity::query()
        ->where('subject_type', $settlement->getMorphClass())
        ->where('subject_id', $settlement->id)
        ->where('event', 'updated')
        ->sole();

    expect($entry->causer_id)->toBe($author->id)
        ->and($entry->attribute_changes->get('old'))->toBe(['region_id' => $example['kyiv']->id])
        ->and($entry->attribute_changes->get('attributes'))->toBe(['region_id' => $example['chernihiv']->id]);
});

it('rejects a region changed without its children at commit', function () {
    $example = transferExample();
    $poland = Country::factory()->create();

    $move = fn () => DB::transaction(function () use ($example, $poland): void {
        DB::table('regions')->where('id', $example['kyiv']->id)->update(['country_id' => $poland->id]);
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');
    });

    try {
        expect($move)->toThrow(QueryException::class, '23503');
    } finally {
        DB::statement('SET CONSTRAINTS ALL DEFERRED');
    }
});

it('moves a settlement in the trash that has an active namesake at the destination', function () {
    $example = transferExample();
    Settlement::factory()->inRegion($example['chernihiv'])->create(['name' => ['uk' => 'Гора']]);
    Settlement::factory()->inDistrict($example['brovary'])->create(['name' => ['uk' => 'Гора']])->delete();

    transferRecord($example['brovary'], ['region_id' => $example['chernihiv']->id], 41, 'region_id');

    expect($example['brovary']->fresh()->region_id)->toBe($example['chernihiv']->id);
});

it('sees no move when the parent id comes as a string', function () {
    $example = transferExample();

    expect(app(TransferChildren::class)->preview($example['brovary'], ['region_id' => (string) $example['kyiv']->id]))->toBe([]);
});

/**
 * The form of the Brovary district sent with a new region.
 *
 * @param  array{kyiv: Region, chernihiv: Region, brovary: District}  $example
 * @return array<string, mixed>
 */
function brovaryForm(array $example, Region $region, ?int $confirmed = null): array
{
    return array_filter([
        'name' => ['uk' => 'Броварський'],
        'region_id' => $region->id,
        'transfer_confirmed' => $confirmed,
    ], fn (mixed $value): bool => $value !== null);
}

it('asks to confirm the move in the form and gives the count to confirm', function (?int $confirmed) {
    $example = transferExample();
    $url = "/admin/geo/districts/{$example['brovary']->id}";

    $response = $this->from("{$url}/edit")
        ->put($url, brovaryForm($example, $example['chernihiv'], $confirmed))
        ->assertRedirect("{$url}/edit")
        ->assertSessionHasErrors(['transfer' => 'Разом із записом буде перенесено: населені пункти — 40. Перенести?']);

    expect(session(SessionKey::FLASH_DATA)['transfer'] ?? null)->toBe(['count' => 40])
        ->and($example['brovary']->fresh()->region_id)->toBe($example['kyiv']->id)
        ->and(Settlement::withTrashed()->where('region_id', $example['chernihiv']->id)->count())->toBe(0);
})->with(['not confirmed' => [null], 'confirmed another count' => [39]]);

it('moves a district with its settlements once confirmed and says what moved', function () {
    $example = transferExample();

    $response = $this->put("/admin/geo/districts/{$example['brovary']->id}", brovaryForm($example, $example['chernihiv'], 40))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/geo/districts');

    $toasts = session(SessionKey::FLASH_DATA)['toasts'];

    expect(array_column($toasts, 'message'))->toBe([
        'Запис «Броварський» збережено.',
        'Разом із записом перенесено: населені пункти — 40.',
    ])
        ->and($example['brovary']->fresh()->region_id)->toBe($example['chernihiv']->id)
        ->and(Settlement::withTrashed()->where('district_id', $example['brovary']->id)->pluck('region_id')->unique()->all())->toBe([$example['chernihiv']->id]);
});

it('moves a region to another country with its districts and settlements once confirmed', function () {
    $example = transferExample();
    $poland = Country::factory()->create(['code' => 'PL']);
    $form = ['name' => ['uk' => 'Київська'], 'country_id' => $poland->id];

    $this->put("/admin/geo/regions/{$example['kyiv']->id}", $form)
        ->assertSessionHasErrors(['transfer' => 'Разом із записом буде перенесено: райони — 1, населені пункти — 40. Перенести?']);

    $this->put("/admin/geo/regions/{$example['kyiv']->id}", [...$form, 'transfer_confirmed' => 41])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/geo/regions');

    expect($example['kyiv']->fresh()->country_id)->toBe($poland->id)
        ->and(Settlement::withTrashed()->where('region_id', $example['kyiv']->id)->pluck('country_id')->unique()->all())->toBe([$poland->id]);
});

it('rejects a confirmed move that would duplicate a settlement on the parent field', function () {
    $example = transferExample();
    Settlement::factory()->inRegion($example['chernihiv'])->create(['name' => ['uk' => 'Гора']]);
    Settlement::factory()->inDistrict($example['brovary'])->create(['name' => ['uk' => 'Гора']]);

    $this->put("/admin/geo/districts/{$example['brovary']->id}", brovaryForm($example, $example['chernihiv'], 41))
        ->assertSessionHasErrors('region_id');

    expect($example['brovary']->fresh()->region_id)->toBe($example['kyiv']->id);
});

it('saves without confirmation when nothing moves along', function () {
    $example = transferExample();
    $empty = District::factory()->for($example['kyiv'])->create(['name' => ['uk' => 'Порожній']]);

    $this->put("/admin/geo/districts/{$example['brovary']->id}", ['name' => ['uk' => 'Броварський р-н'], 'region_id' => (string) $example['kyiv']->id])
        ->assertSessionHasNoErrors();
    $this->put("/admin/geo/districts/{$empty->id}", ['name' => ['uk' => 'Порожній'], 'region_id' => $example['chernihiv']->id])
        ->assertSessionHasNoErrors();

    expect($example['brovary']->fresh()->name->get('uk'))->toBe('Броварський р-н')
        ->and($empty->fresh()->region_id)->toBe($example['chernihiv']->id);
});

it('rejects a confirmation that is not a whole number', function () {
    $example = transferExample();

    $this->put("/admin/geo/districts/{$example['brovary']->id}", [...brovaryForm($example, $example['chernihiv']), 'transfer_confirmed' => 'all'])
        ->assertSessionHasErrors('transfer_confirmed');
});

/**
 * Gora of Brovary district with two streets, one of them in the trash, and
 * the form that moves it to Chernihiv region.
 *
 * @return array{settlement: Settlement, form: array<string, mixed>}
 */
function goraWithStreets(array $example): array
{
    $settlement = Settlement::factory()->inDistrict($example['brovary'])->create(['name' => ['uk' => 'Гора']]);
    Street::factory()->count(2)->for($settlement)->create();
    $settlement->streets()->first()->delete();

    return ['settlement' => $settlement, 'form' => [
        'name' => ['uk' => 'Гора'],
        'country_id' => $example['ukraine']->id,
        'region_id' => $example['chernihiv']->id,
        'district_id' => null,
    ]];
}

it('asks to confirm the move of a settlement with its streets', function (?int $confirmed) {
    $example = transferExample();
    ['settlement' => $settlement, 'form' => $form] = goraWithStreets($example);

    $this->put("/admin/geo/settlements/{$settlement->id}", [...$form, 'transfer_confirmed' => $confirmed])
        ->assertSessionHasErrors(['transfer' => 'Разом із записом буде перенесено: вулиці — 2. Перенести?']);

    expect(session(SessionKey::FLASH_DATA)['transfer'] ?? null)->toBe(['count' => 2])
        ->and($settlement->fresh()->only(['region_id', 'district_id']))->toBe(['region_id' => $example['kyiv']->id, 'district_id' => $example['brovary']->id]);
})->with(['not confirmed' => [null], 'confirmed another count' => [1]]);

it('moves a settlement with its streets once confirmed and says what moved', function () {
    $example = transferExample();
    ['settlement' => $settlement, 'form' => $form] = goraWithStreets($example);

    $this->put("/admin/geo/settlements/{$settlement->id}", [...$form, 'transfer_confirmed' => 2])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/geo/settlements');

    expect(array_column(session(SessionKey::FLASH_DATA)['toasts'], 'message'))->toBe([
        'Запис «Гора (Чернігівська)» збережено.',
        'Разом із записом перенесено: вулиці — 2.',
    ])
        ->and($settlement->fresh()->only(['region_id', 'district_id']))->toBe(['region_id' => $example['chernihiv']->id, 'district_id' => null])
        ->and(Street::withTrashed()->where('settlement_id', $settlement->id)->count())->toBe(2);
});

it('saves a settlement without streets or without a new place without confirmation', function () {
    $example = transferExample();
    ['settlement' => $settlement, 'form' => $form] = goraWithStreets($example);
    $empty = Settlement::factory()->inDistrict($example['brovary'])->create(['name' => ['uk' => 'Порожня']]);

    $this->put("/admin/geo/settlements/{$settlement->id}", [
        ...$form,
        'name' => ['uk' => 'Гора Нова'],
        'region_id' => (string) $example['kyiv']->id,
        'district_id' => (string) $example['brovary']->id,
    ])->assertSessionHasNoErrors();
    $this->put("/admin/geo/settlements/{$empty->id}", [...$form, 'name' => ['uk' => 'Порожня']])
        ->assertSessionHasNoErrors();

    expect($settlement->fresh()->name->get('uk'))->toBe('Гора Нова')
        ->and($empty->fresh()->region_id)->toBe($example['chernihiv']->id);
});
