<?php

namespace App\Models\Geo;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Geo\Concerns\NormalizesGeoText;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use Database\Factories\Geo\StreetTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A kind of street, such as «вулиця» shortened to «вул.»; both names are
 * unique.
 *
 * @property int $id
 * @property Translations $name
 * @property Translations $short_name
 */
#[Table('street_types')]
#[Fillable(['name', 'short_name'])]
#[UseFactory(StreetTypeFactory::class)]
class StreetType extends Model implements HasTrash
{
    /** @use HasFactory<StreetTypeFactory> */
    use HasFactory, LogsChanges, NormalizesGeoText, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $trashChildren = ['streets'];

    /**
     * @var list<string>
     */
    protected array $geoTextAttributes = ['name', 'short_name'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => AsTranslations::class,
            'short_name' => AsTranslations::class,
        ];
    }

    /**
     * @return HasMany<Street, $this>
     */
    public function streets(): HasMany
    {
        return $this->hasMany(Street::class);
    }
}
