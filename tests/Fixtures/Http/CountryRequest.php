<?php

namespace Tests\Fixtures\Http;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saves a fixture country with a translated name where only uk is required.
 */
class CountryRequest extends FormRequest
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
        return Translations::rules('name');
    }
}
