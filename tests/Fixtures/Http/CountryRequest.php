<?php

namespace Tests\Fixtures\Http;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Tests\Fixtures\Models\Country;

/**
 * Saves a fixture country with a translated name where only uk is required,
 * and, when sent, a code unique among active countries, an area and an
 * optional translated nickname whose apostrophes become typographic.
 */
class CountryRequest extends FormRequest
{
    use NormalizesTranslations;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['name', 'nickname'];

    /**
     * @var list<string>
     */
    protected array $nullableTranslationFields = ['nickname'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $country = $this->route('country');

        return [
            ...Translations::rules('name'),
            ...Translations::rules('nickname', nullable: true),
            'code' => [
                'sometimes',
                'required',
                'string',
                'size:2',
                Rule::unique('fixture_countries', 'code')
                    ->whereNull('deleted_at')
                    ->ignore($country instanceof Country ? $country->id : null),
            ],
            'area' => ['sometimes', 'nullable', 'numeric', 'between:0,99999999'],
        ];
    }

    protected function normalizeText(string $text): string
    {
        return str_replace("'", '’', $text);
    }
}
