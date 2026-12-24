<?php

use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Models\Geo\Settlement;
use App\Support\Admin\PermissionChecker;
use App\Support\Geo\GeoAbilities;
use Illuminate\Cookie\CookieValuePrefix;
use Spatie\Activitylog\Models\Activity;
use Tests\Support\Admin\FakePermissions;

const QUICK_CREATE_URL = '/admin/geo/lookup/settlements';

beforeEach(function () {
    app()->setLocale('uk');

    $this->ukraine = Country::factory()->create(['code' => 'UA', 'name' => ['uk' => 'Україна']]);
    $this->poland = Country::factory()->create(['code' => 'PL', 'name' => ['uk' => 'Польща']]);
    $this->kyivRegion = Region::factory()->for($this->ukraine)->create(['name' => ['uk' => 'Київська']]);
    $this->brovarskyi = District::factory()->for($this->kyivRegion)->create(['name' => ['uk' => 'Броварський']]);
});

/**
 * The quick form of a settlement with the given fields over a minimal valid one.
 *
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function quickSettlement(array $fields = []): array
{
    return ['name' => ['uk' => 'Нове Село'], 'country_id' => test()->ukraine->id, ...$fields];
}

it('creates a settlement with a primary postal code as one change log entry', function () {
    $entries = Activity::query()->count();

    $response = $this->postJson(QUICK_CREATE_URL, quickSettlement(['postal_code' => ' 07499 ']))->assertCreated();

    $settlement = Settlement::query()->sole();
    $response->assertExactJson(['id' => $settlement->id, 'label' => 'Нове Село (Україна)']);

    expect($settlement->postalCodes()->get(['code', 'is_primary'])->toArray())->toBe([['code' => '07499', 'is_primary' => true]])
        ->and(Activity::query()->count())->toBe($entries + 1);

    $entry = Activity::query()->latest('id')->firstOrFail();
    expect($entry->event)->toBe('created')
        ->and($entry->subject_id)->toBe($settlement->id)
        ->and($entry->attribute_changes['attributes']['postal_codes'])->toBe(['07499'])
        ->and($entry->attribute_changes['attributes']['primary_postal_code'])->toBe('07499');
});

it('creates a settlement in a district without a postal code', function () {
    $this->postJson(QUICK_CREATE_URL, quickSettlement([
        'region_id' => $this->kyivRegion->id,
        'district_id' => $this->brovarskyi->id,
        'postal_code' => '',
    ]))->assertCreated()->assertJsonPath('label', 'Нове Село (Броварський, Київська)');

    $settlement = Settlement::query()->sole();
    expect($settlement->district_id)->toBe($this->brovarskyi->id)
        ->and($settlement->postalCodes()->count())->toBe(0);
});

it('reports invalid input at its field and creates nothing', function (Closure $fields, string|array $errorFields) {
    $this->postJson(QUICK_CREATE_URL, quickSettlement($fields->call($this)))
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors($errorFields)
        ->assertJsonMissingPath('duplicate');

    expect(Settlement::query()->count())->toBe(0);
})->with([
    'name of spaces' => [fn () => ['name' => ['uk' => '   ']], ['name', 'name.uk']],
    'name in another language' => [fn () => ['name' => ['uk' => 'Нове Село', 'en' => 'New Village']], 'name'],
    'name over 255 characters' => [fn () => ['name' => ['uk' => str_repeat('а', 256)]], 'name.uk'],
    'no country' => [fn () => ['country_id' => null], 'country_id'],
    'district without a region' => [fn () => ['district_id' => $this->brovarskyi->id], 'district_id'],
    'region of another country' => [fn () => ['country_id' => $this->poland->id, 'region_id' => $this->kyivRegion->id], 'region_id'],
    'country in the trash' => [function () {
        $this->poland->delete();

        return ['country_id' => $this->poland->id];
    }, 'country_id'],
]);

it('checks the postal code against the format of the country', function (string $country, string $code, ?string $saved) {
    $response = $this->postJson(QUICK_CREATE_URL, quickSettlement([
        'country_id' => match ($country) {
            'UA' => $this->ukraine->id,
            'PL' => $this->poland->id,
            default => Country::factory()->create(['code' => $country])->id,
        },
        'postal_code' => $code,
    ]));

    if ($saved === null) {
        $response->assertUnprocessable()->assertOnlyJsonValidationErrors('postal_code');
        expect(Settlement::query()->count())->toBe(0);
    } else {
        $response->assertCreated();
        expect(Settlement::query()->sole()->postalCodes()->pluck('code')->all())->toBe([$saved]);
    }
})->with([
    'Ukraine' => ['UA', '07400', '07400'],
    'Ukraine with spaces' => ['UA', ' 07400 ', '07400'],
    'Ukraine, four digits' => ['UA', '0749', null],
    'Ukraine, six digits' => ['UA', '074000', null],
    'Ukraine, a letter' => ['UA', '07400a', null],
    'Poland' => ['PL', '00-950', '00-950'],
    'Great Britain in lower case' => ['GB', 'sw1a 1aa', 'SW1A 1AA'],
    'starts with a hyphen' => ['GB', '-950', null],
    'one character' => ['GB', '1', null],
    'eleven characters' => ['GB', '12345678901', null],
]);

it('offers the existing settlement instead of a duplicate', function () {
    $existing = Settlement::factory()->inDistrict($this->brovarskyi)->create(['name' => ['uk' => 'Гора']]);
    $message = 'Населений пункт «Гора (Броварський, Київська)» тут уже є.';

    $this->postJson(QUICK_CREATE_URL, quickSettlement([
        'name' => ['uk' => ' гора '],
        'region_id' => $this->kyivRegion->id,
        'district_id' => $this->brovarskyi->id,
    ]))->assertUnprocessable()->assertExactJson([
        'message' => $message,
        'errors' => ['name.uk' => [$message]],
        'duplicate' => ['id' => $existing->id, 'label' => 'Гора (Броварський, Київська)'],
    ]);

    expect(Settlement::query()->count())->toBe(1);
});

it('creates a new settlement when the same one is only in the trash', function () {
    $trashed = Settlement::factory()->inDistrict($this->brovarskyi)->create(['name' => ['uk' => 'Гора']]);
    $trashed->delete();

    $this->postJson(QUICK_CREATE_URL, quickSettlement([
        'name' => ['uk' => 'Гора'],
        'region_id' => $this->kyivRegion->id,
        'district_id' => $this->brovarskyi->id,
    ]))->assertCreated();

    expect(Settlement::query()->sole()->id)->not->toBe($trashed->id)
        ->and($trashed->fresh()->trashed())->toBeTrue();
});

it('rejects a request without a csrf token', function () {
    enableCsrf();

    $this->postJson(QUICK_CREATE_URL, quickSettlement())->assertStatus(419);

    expect(Settlement::query()->count())->toBe(0);
});

it('accepts the csrf token that scripts read from the cookie', function () {
    enableCsrf();
    $token = encrypt(CookieValuePrefix::create('XSRF-TOKEN', app('encrypter')->getKey()).'token', false);

    $this->withSession(['_token' => 'token'])
        ->postJson(QUICK_CREATE_URL, quickSettlement(), ['X-XSRF-TOKEN' => $token])
        ->assertCreated();
});

it('needs its own permission, which no other geography permission replaces', function () {
    $entries = Activity::query()->count();
    $others = array_values(array_diff(GeoAbilities::all(), [GeoAbilities::QUICK_CREATE]));

    $this->app->instance(PermissionChecker::class, new FakePermissions($others));
    $this->postJson(QUICK_CREATE_URL, quickSettlement())->assertForbidden();

    expect(Settlement::withTrashed()->count())->toBe(0)
        ->and(Activity::query()->count())->toBe($entries);

    $this->app->instance(PermissionChecker::class, new FakePermissions([GeoAbilities::QUICK_CREATE]));
    $this->postJson(QUICK_CREATE_URL, quickSettlement())->assertCreated();
});
