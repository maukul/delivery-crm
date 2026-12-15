<?php

namespace App\Models\Geo;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Labelled;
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
class StreetType extends Model implements HasTrash, Labelled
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
     * @var list<string>
     */
    protected array $trashUniqueChecks = ['duplicateNameOnRestore', 'duplicateShortNameOnRestore'];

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

    /**
     * An active street type with the same name, which blocks restoring.
     *
     * @return array{fields: list<string>, record: self}|null
     */
    public function duplicateNameOnRestore(): ?array
    {
        return $this->activeWithSame('name');
    }

    /**
     * An active street type with the same short name, which blocks
     * restoring.
     *
     * @return array{fields: list<string>, record: self}|null
     */
    public function duplicateShortNameOnRestore(): ?array
    {
        return $this->activeWithSame('short_name');
    }

    /**
     * @param  'name'|'short_name'  $field
     * @return array{fields: list<string>, record: self}|null
     */
    private function activeWithSame(string $field): ?array
    {
        $duplicate = static::query()
            ->whereKeyNot($this->getKey())
            ->whereRaw("lower({$field}->>'uk') = lower(?)", [$this->{$field}->get('uk')])
            ->first();

        return $duplicate === null ? null : ['fields' => [$field], 'record' => $duplicate];
    }

    /**
     * «вулиця (вул.)».
     */
    public function label(?string $locale = null): string
    {
        return sprintf('%s (%s)', $this->name->get($locale), $this->short_name->get($locale));
    }
}
