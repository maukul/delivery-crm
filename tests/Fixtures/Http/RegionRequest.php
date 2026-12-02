<?php

namespace Tests\Fixtures\Http;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saves a fixture region with a translated name where uk and en are required.
 */
class RegionRequest extends FormRequest
{
    use NormalizesTranslations;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['name'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fixture_country_id' => ['required', 'integer', 'exists:fixture_countries,id'],
            ...Translations::rules('name', required: ['uk', 'en']),
        ];
    }
}
