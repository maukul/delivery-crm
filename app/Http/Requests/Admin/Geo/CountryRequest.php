<?php

namespace App\Http\Requests\Admin\Geo;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Http\Requests\Concerns\RejectsConcurrentDuplicates;
use App\Models\Geo\Country;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Saves a country: a translated name and an ISO 3166-1 alpha-2 code, kept
 * in upper case and unique among active countries.
 *
 * The admin.can middleware of the route has already checked the permission.
 */
class CountryRequest extends FormRequest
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

    protected function prepareForValidation(): void
    {
        $this->normalizeTranslations();

        $code = $this->input('code');

        if (is_string($code)) {
            $this->merge(['code' => strtoupper(trim($code, Translations::WHITESPACE))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...Translations::rules('name'),
            'code' => [
                'required',
                'string',
                'regex:/^[A-Z]{2}$/',
                Rule::unique('countries', 'code')->whereNull('deleted_at')->ignore($this->country()),
            ],
        ];
    }

    private function country(): ?Country
    {
        $country = $this->route('country');

        return $country instanceof Country ? $country : null;
    }
}
