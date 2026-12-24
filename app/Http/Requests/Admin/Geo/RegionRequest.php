<?php

namespace App\Http\Requests\Admin\Geo;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Http\Requests\Concerns\RejectsConcurrentDuplicates;
use App\Models\Geo\Region;
use App\Rules\UniqueGeoName;
use App\Support\Geo\GeoText;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Saves a region: a translated name, unique in uk among the active regions
 * of its country, and a country outside the trash.
 *
 * The admin.can middleware of the route has already checked the permission.
 */
class RegionRequest extends FormRequest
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
        $rules['name.uk'][] = new UniqueGeoName('regions', ['country_id' => $this->input('country_id')], $this->region()?->id);

        return [
            ...$rules,
            'transfer_confirmed' => ['nullable', 'integer'],
            'country_id' => ['bail', 'required', 'integer', Rule::exists('countries', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['country_id.exists' => __('validation.selectable')];
    }

    protected function normalizeText(string $text): string
    {
        return GeoText::normalize($text);
    }

    private function region(): ?Region
    {
        $region = $this->route('region');

        return $region instanceof Region ? $region : null;
    }
}
