<?php

namespace App\Http\Requests\Admin\Geo;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Http\Requests\Concerns\RejectsConcurrentDuplicates;
use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Models\Geo\StreetType;
use App\Rules\PostalCode;
use App\Rules\UniqueGeoName;
use App\Support\Geo\GeoText;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Saves a street: a translated name, unique in uk among the active streets
 * of its settlement with the same type (streets without a type share one),
 * a settlement and an optional type outside the trash, and an optional
 * postal code in the format of the country of the settlement.
 *
 * The admin.can middleware of the route has already checked the permission.
 */
class StreetRequest extends FormRequest
{
    use NormalizesTranslations, RejectsConcurrentDuplicates;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['name'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = Translations::rules('name');
        $rules['name.uk'][] = new UniqueGeoName(
            'streets',
            ['settlement_id' => $this->input('settlement_id'), 'street_type_id' => $this->input('street_type_id')],
            $this->street()?->id,
            optionalScope: ['street_type_id'],
        );

        return [
            ...$rules,
            'settlement_id' => ['bail', 'required', 'integer', Rule::exists('settlements', 'id')->whereNull('deleted_at')],
            'street_type_id' => ['bail', 'nullable', 'integer', Rule::exists('street_types', 'id')->whereNull('deleted_at')],
            'postal_code' => ['nullable', new PostalCode($this->countryCode())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'settlement_id.exists' => __('validation.selectable'),
            'street_type_id.exists' => __('validation.selectable'),
        ];
    }

    /**
     * The settlement and the type of the street, for ActiveRecordLock.
     *
     * @return array<string, array{class-string<Settlement>|class-string<StreetType>, int|string|null}>
     */
    public function parents(): array
    {
        return [
            'settlement_id' => [Settlement::class, $this->validated('settlement_id')],
            'street_type_id' => [StreetType::class, $this->validated('street_type_id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslations();

        // A type left out is a type cleared, so the unique check sees what will be saved.
        $this->merge(['street_type_id' => $this->input('street_type_id')]);

        $code = $this->input('postal_code');

        if (is_string($code)) {
            $code = PostalCode::normalize($code);
            $this->merge(['postal_code' => $code === '' ? null : $code]);
        }
    }

    protected function normalizeText(string $text): string
    {
        return GeoText::normalize($text);
    }

    /**
     * The code of the country of the chosen settlement, which sets the
     * format of the postal code; null while no settlement is chosen.
     */
    private function countryCode(): ?string
    {
        $settlementId = $this->input('settlement_id');

        if (! is_int($settlementId) && ! (is_string($settlementId) && ctype_digit($settlementId))) {
            return null;
        }

        return Settlement::query()
            ->join('countries', 'countries.id', '=', 'settlements.country_id')
            ->whereKey((int) $settlementId)
            ->value('countries.code');
    }

    private function street(): ?Street
    {
        $street = $this->route('street');

        return $street instanceof Street ? $street : null;
    }
}
