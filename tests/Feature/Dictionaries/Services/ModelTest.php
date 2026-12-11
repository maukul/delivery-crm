<?php

use App\Enums\ServiceScope;
use App\Exceptions\TrashActionDenied;
use App\Models\Currency;
use App\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * A row for a plain insert into services, with these values changed.
 *
 * @param  array<string, mixed>  $values
 * @return array<string, mixed>
 */
function serviceRow(array $values = []): array
{
    return array_merge([
        'code' => 'freight',
        'name' => '{"uk": "Вантажні перевезення"}',
        'scope' => 'domestic',
        'currency_id' => Currency::factory()->create()->id,
        'volumetric_factor' => 250,
        'show_in_widget' => false,
        'position' => 10,
        'created_at' => now(),
        'updated_at' => now(),
    ], $values);
}

it('stores a service with its scope, currency and factor', function () {
    app()->setLocale('uk');
    $currency = Currency::factory()->create(['code' => 'USD']);

    $service = Service::factory()->international()->for($currency)->create([
        'code' => 'aviation-express',
        'name' => ['uk' => 'Авіа-експрес'],
        'volumetric_factor' => '166.67',
    ]);

    expect($service->fresh())
        ->scope->toBe(ServiceScope::International)
        ->volumetric_factor->toBe('166.67')
        ->show_in_widget->toBeFalse()
        ->currency->code->toBe('USD')
        ->optionLabel()->toBe('Авіа-експрес');
});

it('accepts a code of lower case words joined by hyphens', function (string $code) {
    DB::table('services')->insert(serviceRow(['code' => $code]));

    expect(Service::query()->where('code', $code)->exists())->toBeTrue();
})->with(['express-city', 'a1', 'freight']);

it('rejects malformed values in the database', function (array $values) {
    expect(fn () => DB::table('services')->insert(serviceRow($values)))->toThrow(QueryException::class);
})->with([
    'upper case code' => [['code' => 'Express']],
    'code starting with a digit' => [['code' => '1st']],
    'double hyphen' => [['code' => 'ex--city']],
    'trailing hyphen' => [['code' => 'city-']],
    'one letter' => [['code' => 'a']],
    'cyrillic' => [['code' => 'курʼєр']],
    'too long' => [['code' => str_repeat('a', 51)]],
    'unknown scope' => [['scope' => 'local']],
    'zero factor' => [['volumetric_factor' => 0]],
    'factor over ten thousand' => [['volumetric_factor' => 10000.01]],
    'negative position' => [['position' => -1]],
    'position over 9999' => [['position' => 10000]],
    'missing currency' => [['currency_id' => 999999]],
]);

it('does not change the code after creation', function () {
    $service = Service::factory()->create(['code' => 'freight']);

    expect(fn () => $service->update(['code' => 'cargo']))->toThrow(LogicException::class)
        ->and($service->fresh()->code)->toBe('freight');
});

it('keeps the currency it uses in the database', function () {
    $service = Service::factory()->create();

    expect(fn () => DB::table('currencies')->where('id', $service->currency_id)->delete())->toThrow(QueryException::class);
});

describe('restoring', function () {
    it('waits for the currency to leave the trash and become active', function () {
        app()->setLocale('uk');
        $currency = Currency::factory()->create(['code' => 'EUR', 'name' => ['uk' => 'Євро']]);
        $service = Service::factory()->for($currency)->create();
        $service->delete();
        $currency->delete();

        expect(trashDenial(fn () => $service->fresh()->restore())->reason)->toBe(TrashActionDenied::PARENT_TRASHED);

        $currency->restore();
        $currency->update(['is_active' => false]);
        $denial = trashDenial(fn () => $service->fresh()->restore());

        expect($denial->reason)->toBe(TrashActionDenied::PARENT_INACTIVE)
            ->and($denial->details['title'])->toBe('EUR — Євро')
            ->and($service->fresh()->trashed())->toBeTrue();

        $currency->update(['is_active' => true]);
        $service->fresh()->restore();

        expect($service->fresh()->trashed())->toBeFalse();
    });
});

describe('the next position', function () {
    it('follows the last active service', function () {
        Service::factory()->create(['position' => 10]);
        Service::factory()->create(['position' => 80]);
        Service::factory()->create(['position' => 500])->delete();

        expect(Service::nextPosition())->toBe(90);
    });

    it('starts at ten', function () {
        expect(Service::nextPosition())->toBe(10);
    });

    it('stops at 9999', function () {
        Service::factory()->create(['position' => 9995]);

        expect(Service::nextPosition())->toBe(9999);
    });
});

it('offers active services by position, then by name', function () {
    app()->setLocale('uk');
    Service::factory()->create(['code' => 'freight', 'position' => 20, 'name' => ['uk' => 'Вантаж']]);
    Service::factory()->create(['code' => 'express', 'position' => 10, 'name' => ['uk' => 'Експрес']]);
    Service::factory()->create(['code' => 'cargo', 'position' => 10, 'name' => ['uk' => 'Авіа']]);
    Service::factory()->create(['code' => 'old', 'position' => 1])->delete();

    expect(Service::selectableQuery()->ordered()->pluck('code')->all())->toBe(['cargo', 'express', 'freight']);
});

it('names the intra-city service by its code', function () {
    expect(Service::CODE_INTRA_CITY)->toBe('express-city');
});

it('names the scopes and the table in the interface language', function (string $locale, string $domestic, string $international, string $table) {
    app()->setLocale($locale);

    expect(ServiceScope::Domestic->label())->toBe($domestic)
        ->and(ServiceScope::International->label())->toBe($international)
        ->and(__('models.services'))->toBe($table);
})->with([
    'uk' => ['uk', 'Внутрішня', 'Міжнародна', 'Послуги'],
    'ru' => ['ru', 'Внутренняя', 'Международная', 'Услуги'],
    'en' => ['en', 'Domestic', 'International', 'Services'],
]);
