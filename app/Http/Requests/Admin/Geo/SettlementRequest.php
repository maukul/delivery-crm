<?php

namespace App\Http\Requests\Admin\Geo;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Models\Geo\Country;
use App\Models\Geo\District;
use App\Models\Geo\Region;
use App\Rules\PostalCode;
use App\Support\Geo\GeoText;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Saves a settlement: a translated name, optional kinds, a country with an
 * optional region of that country and district of that region, up to 20
 * alternative names and up to 50 postal codes in the format of the country.
 *
 * Duplicates of other settlements are rejected by SaveSettlement, which
 * checks them under a lock of the country.
 *
 * The admin.can middleware of the route has already checked the permission.
 */
class SettlementRequest extends FormRequest
{
    use NormalizesTranslations;

    public const int MAX_ALIASES = 20;

    public const int MAX_POSTAL_CODES = 50;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['name', 'kind', 'kind_short'];

    /**
     * @var list<string>
     */
    protected array $nullableTranslationFields = ['kind', 'kind_short'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Translations::rules('name'),
            ...Translations::rules('kind', max: 100, nullable: true),
            ...Translations::rules('kind_short', max: 20, nullable: true),
            'country_id' => ['bail', 'required', 'integer', Rule::exists('countries', 'id')->whereNull('deleted_at')],
            'region_id' => ['bail', 'nullable', 'integer', Rule::exists('regions', 'id')->whereNull('deleted_at')],
            'district_id' => ['bail', 'nullable', 'integer', Rule::exists('districts', 'id')->whereNull('deleted_at')],
            'aliases' => ['array', 'max:'.self::MAX_ALIASES],
            'aliases.*' => ['string', 'max:255'],
            'postal_codes' => ['array', 'max:'.self::MAX_POSTAL_CODES],
            'postal_codes.*' => ['array:code,primary'],
            'postal_codes.*.code' => ['required', new PostalCode($this->countryCode())],
            'postal_codes.*.primary' => ['nullable', 'boolean'],
            'transfer_confirmed' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'country_id.exists' => __('validation.selectable'),
            'region_id.exists' => __('validation.selectable'),
            'district_id.exists' => __('validation.selectable'),
        ];
    }

    /**
     * The region belongs to the country and the district to the region
     * (FR-003-32), checked once each of them is valid on its own.
     *
     * @return list<\Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['country_id', 'region_id', 'district_id'])) {
                return;
            }

            $regionId = $this->input('region_id');
            $districtId = $this->input('district_id');

            if ($regionId !== null && (int) Region::query()->whereKey($regionId)->value('country_id') !== (int) $this->input('country_id')) {
                $validator->errors()->add('region_id', __('geo.settlement.region_country'));
            }

            if ($districtId === null) {
                return;
            }

            if ($regionId === null) {
                $validator->errors()->add('district_id', __('geo.settlement.district_without_region'));
            } elseif ((int) District::query()->whereKey($districtId)->value('region_id') !== (int) $regionId) {
                $validator->errors()->add('district_id', __('geo.settlement.district_region'));
            }
        }];
    }

    /**
     * The fields of the settlement itself, without its parts.
     *
     * @return array<string, mixed>
     */
    public function settlement(): array
    {
        return $this->safe()->only(['name', 'kind', 'kind_short', 'country_id', 'region_id', 'district_id']);
    }

    /**
     * The count of streets the staff member agreed to move with the
     * settlement, or null before the question.
     */
    public function confirmedTransfer(): ?int
    {
        $confirmed = $this->validated('transfer_confirmed');

        return $confirmed === null ? null : (int) $confirmed;
    }

    /**
     * @return list<string>
     */
    public function aliases(): array
    {
        return array_values($this->validated('aliases', []));
    }

    /**
     * @return list<array{code: string, primary: bool}>
     */
    public function postalCodes(): array
    {
        return array_map(
            fn (array $code): array => ['code' => $code['code'], 'primary' => (bool) ($code['primary'] ?? false)],
            array_values($this->validated('postal_codes', [])),
        );
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslations();

        // A parent left out is a parent cleared, so the checks see what will be saved.
        $this->merge(['region_id' => $this->input('region_id'), 'district_id' => $this->input('district_id')]);

        // Empty lines are dropped with the keys of the rest kept: errors name the lines of the form.

        $aliases = $this->input('aliases');

        if (is_array($aliases)) {
            $aliases = array_map(fn (mixed $alias): mixed => is_string($alias) ? trim(GeoText::normalize($alias), Translations::WHITESPACE) : $alias, $aliases);
            $this->merge(['aliases' => array_filter($aliases, fn (mixed $alias): bool => $alias !== '' && $alias !== null)]);
        }

        $codes = $this->input('postal_codes');

        if (is_array($codes)) {
            $codes = array_map(function (mixed $code): mixed {
                if (is_array($code) && is_string($code['code'] ?? null)) {
                    $code['code'] = PostalCode::normalize($code['code']);
                }

                return $code;
            }, $codes);
            $this->merge(['postal_codes' => array_filter($codes, fn (mixed $code): bool => ! is_array($code) || ! in_array($code['code'] ?? null, ['', null], true))]);
        }
    }

    protected function normalizeText(string $text): string
    {
        return GeoText::normalize($text);
    }

    /**
     * The code of the chosen country, which sets the format of postal codes;
     * null while no active country is chosen.
     */
    protected function countryCode(): ?string
    {
        $countryId = $this->input('country_id');

        if (! is_int($countryId) && ! (is_string($countryId) && ctype_digit($countryId))) {
            return null;
        }

        return Country::query()->whereKey((int) $countryId)->value('code');
    }
}
