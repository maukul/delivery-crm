<?php

namespace App\Http\Requests\Admin\Geo;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Http\Requests\Concerns\RejectsConcurrentDuplicates;
use App\Models\Geo\District;
use App\Rules\UniqueGeoName;
use App\Support\Geo\GeoText;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Saves a district: a translated name, unique in uk among the active
 * districts of its region, and a region outside the trash. The country is
 * the one of the region and is not entered.
 *
 * The admin.can middleware of the route has already checked the permission.
 */
class DistrictRequest extends FormRequest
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
        $rules['name.uk'][] = new UniqueGeoName('districts', ['region_id' => $this->input('region_id')], $this->district()?->id);

        return [
            ...$rules,
            'transfer_confirmed' => ['nullable', 'integer'],
            'region_id' => ['bail', 'required', 'integer', Rule::exists('regions', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['region_id.exists' => __('validation.selectable')];
    }

    protected function normalizeText(string $text): string
    {
        return GeoText::normalize($text);
    }

    private function district(): ?District
    {
        $district = $this->route('district');

        return $district instanceof District ? $district : null;
    }
}
