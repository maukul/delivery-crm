<?php

namespace App\Http\Requests\Admin\Geo;

use App\Http\Requests\Concerns\NormalizesTranslations;
use App\Http\Requests\Concerns\RejectsConcurrentDuplicates;
use App\Models\Geo\StreetType;
use App\Rules\UniqueGeoName;
use App\Support\Geo\GeoText;
use App\Support\Translations\Translations;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saves a street type: a translated name and short name, each unique in uk
 * among the active street types.
 *
 * The admin.can middleware of the route has already checked the permission.
 */
class StreetTypeRequest extends FormRequest
{
    use NormalizesTranslations, RejectsConcurrentDuplicates;

    /**
     * @var list<string>
     */
    protected array $translationFields = ['name', 'short_name'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $ignoreId = $this->streetType()?->id;
        $rules = [
            ...Translations::rules('name', max: 100),
            ...Translations::rules('short_name', max: 20),
        ];
        $rules['name.uk'][] = new UniqueGeoName('street_types', [], $ignoreId);
        $rules['short_name.uk'][] = new UniqueGeoName('street_types', [], $ignoreId, 'short_name');

        return $rules;
    }

    protected function normalizeText(string $text): string
    {
        return GeoText::normalize($text);
    }

    private function streetType(): ?StreetType
    {
        $streetType = $this->route('street_type');

        return $streetType instanceof StreetType ? $streetType : null;
    }
}
