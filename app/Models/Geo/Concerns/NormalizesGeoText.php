<?php

namespace App\Models\Geo\Concerns;

use App\Support\Geo\GeoText;
use App\Support\Translations\Translations;
use Illuminate\Database\Eloquent\Model;

/**
 * Brings apostrophes in names to one form on every save, so records written
 * past the forms, such as by an import, match the same searches. The model
 * lists the attributes in `protected array $geoTextAttributes`: translated
 * ones or plain strings.
 *
 * @mixin Model
 */
trait NormalizesGeoText
{
    protected string $trashSearchUsing = 'geoSearchTerm';

    public static function bootNormalizesGeoText(): void
    {
        static::saving(function (self $model): void {
            $model->normalizeGeoText();
        });
    }

    protected function geoSearchTerm(string $term): string
    {
        return GeoText::normalize($term);
    }

    protected function normalizeGeoText(): void
    {
        foreach ($this->geoTextAttributes as $attribute) {
            $value = $this->getAttribute($attribute);

            if ($value instanceof Translations) {
                $this->setAttribute($attribute, array_map(GeoText::normalize(...), $value->toArray()));
            } elseif (is_string($value)) {
                $this->setAttribute($attribute, GeoText::normalize($value));
            }
        }
    }
}
