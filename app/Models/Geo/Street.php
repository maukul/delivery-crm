<?php

namespace App\Models\Geo;

use App\Models\Concerns\LogsChanges;
use App\Models\Concerns\Trashable;
use App\Models\Concerns\UsesTimestampTz;
use App\Models\Contracts\HasTrash;
use App\Models\Contracts\Labelled;
use App\Models\Geo\Concerns\NormalizesGeoText;
use App\Models\Geo\Concerns\ReadsTrashedParents;
use App\Support\Translations\AsTranslations;
use App\Support\Translations\Translatable;
use App\Support\Translations\Translations;
use Database\Factories\Geo\StreetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A street of a settlement, optionally of a street type and with its own
 * postal code.
 *
 * @property int $id
 * @property int $settlement_id
 * @property int|null $street_type_id
 * @property Translations $name
 * @property string|null $postal_code
 */
#[Table('streets')]
#[Fillable(['settlement_id', 'street_type_id', 'name', 'postal_code'])]
#[UseFactory(StreetFactory::class)]
class Street extends Model implements HasTrash, Labelled
{
    /** @use HasFactory<StreetFactory> */
    use HasFactory, LogsChanges, NormalizesGeoText, ReadsTrashedParents, Translatable, Trashable, UsesTimestampTz;

    /**
     * @var list<string>
     */
    protected array $trashParents = ['settlement', 'streetType'];

    /**
     * @var list<string>
     */
    protected array $geoTextAttributes = ['name'];

    protected string $trashTitleUsing = 'label';

    /**
     * @var list<string>
     */
    protected array $trashTitleParents = ['streetType'];

    /**
     * @var list<string>
     */
    protected array $trashUniqueChecks = ['duplicateOnRestore'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => AsTranslations::class,
        ];
    }

    /**
     * @return BelongsTo<Settlement, $this>
     */
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }

    /**
     * @return BelongsTo<StreetType, $this>
     */
    public function streetType(): BelongsTo
    {
        return $this->belongsTo(StreetType::class);
    }

    /**
     * An active street of the settlement with the same type and name, which
     * blocks restoring; streets without a type count as one type.
     *
     * @return array{fields: list<string>, record: self}|null
     */
    public function duplicateOnRestore(): ?array
    {
        $duplicate = static::query()
            ->whereKeyNot($this->getKey())
            ->where('settlement_id', $this->settlement_id)
            ->where('street_type_id', $this->street_type_id)
            ->whereRaw("lower(name->>'uk') = lower(?)", [$this->name->get('uk')])
            ->first();

        return $duplicate === null ? null : ['fields' => ['street_type_id', 'name'], 'record' => $duplicate];
    }

    /**
     * The short type and the name: «вул. Хрещатик», or «Майдан» without a
     * type.
     */
    public function label(?string $locale = null): string
    {
        /** @var StreetType|null $type */
        $type = $this->parentWithTrashed('streetType');

        return trim(($type?->short_name->get($locale) ?? '').' '.$this->name->get($locale));
    }
}
