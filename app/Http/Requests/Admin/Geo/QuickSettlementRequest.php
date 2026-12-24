<?php

namespace App\Http\Requests\Admin\Geo;

use App\Rules\PostalCode;
use App\Support\Translations\Translations;
use Illuminate\Support\Arr;

/**
 * Creates a settlement from the form of another module: a name in uk, a country
 * with an optional region and district, and an optional postal code, under
 * the same rules as in the reference book.
 */
class QuickSettlementRequest extends SettlementRequest
{
    /**
     * @var list<string>
     */
    protected array $translationFields = ['name'];

    /**
     * @var list<string>
     */
    protected array $nullableTranslationFields = [];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'array:'.Translations::FALLBACK_LOCALE],
            ...Arr::only(Translations::rules('name'), ['name.'.Translations::FALLBACK_LOCALE]),
            ...Arr::only(parent::rules(), ['country_id', 'region_id', 'district_id']),
            'postal_code' => ['nullable', new PostalCode($this->countryCode())],
        ];
    }

    public function postalCode(): ?string
    {
        return $this->validated('postal_code');
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $code = $this->input('postal_code');

        if (is_string($code)) {
            $code = PostalCode::normalize($code);
            $this->merge(['postal_code' => $code === '' ? null : $code]);
        }
    }
}
