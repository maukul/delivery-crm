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
    public static function bootNormalizesGeoText(): void
    {
        static::saving(function (Model $model): void {
            /** @var static $model */
            foreach ($model->geoTextAttributes as $attribute) {
                $value = $model->getAttribute($attribute);

                if ($value instanceof Translations) {
                    $model->setAttribute($attribute, array_map(GeoText::normalize(...), $value->toArray()));
                } elseif (is_string($value)) {
                    $model->setAttribute($attribute, GeoText::normalize($value));
                }
            }
        });
    }
}
