<?php

use App\Exceptions\TrashActionDenied;
use App\Models\Currency;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

it('stores a currency with its rate, state and name', function () {
    app()->setLocale('uk');
    $currency = Currency::factory()->create(['code' => 'USD', 'rate' => '41.2', 'name' => ['uk' => 'Долар США', 'en' => 'US dollar']]);

    expect($currency->fresh())
        ->rate->toBe('41.200000')
        ->is_active->toBeTrue()
        ->optionLabel()->toBe('USD — Долар США');
});

it('rejects a malformed code or rate in the database', function (array $values) {
    $row = array_merge(['code' => 'USD', 'name' => '{"uk": "Долар"}', 'rate' => 41, 'created_at' => now(), 'updated_at' => now()], $values);

    expect(fn () => DB::table('currencies')->insert($row))->toThrow(QueryException::class);
})->with([
    'two letters' => [['code' => 'US']],
    'four letters' => [['code' => 'USDT']],
    'lower case' => [['code' => 'usd']],
    'a digit' => [['code' => 'U5D']],
    'zero rate' => [['rate' => 0]],
    'negative rate' => [['rate' => -1]],
    'a million' => [['rate' => 1000000]],
]);

it('sets the moment of the rate on creation', function () {
    Carbon::setTestNow('2026-12-11 10:00:00');

    expect(Currency::factory()->create()->rate_changed_at->toDateTimeString())->toBe('2026-12-11 10:00:00');
});

it('moves the moment of the rate only when the rate changes', function () {
    Carbon::setTestNow('2026-12-11 10:00:00');
    $currency = Currency::factory()->create(['rate' => '41.2']);

    Carbon::setTestNow('2026-12-11 11:00:00');
    $currency->update(['rate' => '41.20', 'name' => ['uk' => 'Долар']]);
    expect($currency->fresh()->rate_changed_at->toDateTimeString())->toBe('2026-12-11 10:00:00');

    Carbon::setTestNow('2026-12-11 12:00:00');
    $currency->update(['rate' => 42]);
    expect($currency->fresh()->rate_changed_at->toDateTimeString())->toBe('2026-12-11 12:00:00');
});

it('does not change the code after creation', function () {
    $currency = Currency::factory()->create(['code' => 'USD']);

    expect(fn () => $currency->update(['code' => 'EUR']))->toThrow(LogicException::class)
        ->and($currency->fresh()->code)->toBe('USD');
});

describe('the base currency', function () {
    it('keeps the rate of one and stays active', function (array $change) {
        $base = Currency::factory()->base()->create();

        expect(fn () => $base->update($change))->toThrow(LogicException::class)
            ->and($base->fresh())->rate->toBe('1.000000')->is_active->toBeTrue();
    })->with([
        'rate' => [['rate' => 2]],
        'inactive' => [['is_active' => false]],
    ]);

    it('accepts a new name', function () {
        $base = Currency::factory()->base()->create();

        $base->update(['name' => ['uk' => 'Українська гривня']]);

        expect($base->fresh()->name->get('uk'))->toBe('Українська гривня');
    });

    it('does not go to the trash', function () {
        $base = Currency::factory()->base()->create();

        try {
            $base->delete();
            $this->fail('The base currency went to the trash.');
        } catch (TrashActionDenied $denied) {
            expect($denied->reason)->toBe(TrashActionDenied::PROTECTED_RECORD);
        }

        expect($base->fresh()->trashed())->toBeFalse();
    });

    it('cannot be changed by plain SQL either', function (array $change) {
        Currency::factory()->base()->create();

        expect(fn () => DB::table('currencies')->where('code', 'UAH')->update($change))->toThrow(QueryException::class);
    })->with([
        'rate' => [['rate' => 2]],
        'inactive' => [['is_active' => false]],
        'trash' => [['deleted_at' => '2026-12-11 10:00:00']],
    ]);
});

it('keeps codes unique among active currencies', function () {
    $old = Currency::factory()->create(['code' => 'EUR']);
    $old->delete();

    Currency::factory()->create(['code' => 'EUR']);

    expect(fn () => Currency::factory()->create(['code' => 'EUR']))->toThrow(QueryException::class);
});

it('offers active currencies in code order', function () {
    Currency::factory()->create(['code' => 'USD']);
    Currency::factory()->create(['code' => 'EUR']);
    Currency::factory()->inactive()->create(['code' => 'PLN']);
    Currency::factory()->create(['code' => 'GBP'])->delete();

    expect(Currency::selectableQuery()->ordered()->pluck('code')->all())->toBe(['EUR', 'USD']);
});

it('keeps its state through the trash', function (bool $active) {
    $currency = Currency::factory()->create(['is_active' => $active]);

    $currency->delete();
    $currency->restore();

    expect($currency->fresh()->is_active)->toBe($active);
})->with(['active' => true, 'inactive' => false]);

it('names the table in trash messages', function () {
    app()->setLocale('uk');

    expect(__('models.currencies'))->toBe('валюти');
});
