<?php

namespace App\Support\Translations;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\ComparesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use JsonException;

/**
 * Casts a jsonb column to Translations and validates it both ways.
 *
 * Required locales are the cast parameters: `AsTranslations::class.':uk,en'`.
 *
 * @implements CastsAttributes<Translations, Translations|array<mixed>>
 */
final class AsTranslations implements CastsAttributes, ComparesCastableAttributes
{
    /**
     * @var list<string>
     */
    private array $required;

    public function __construct(string ...$required)
    {
        $this->required = $required === [] ? [Translations::FALLBACK_LOCALE] : array_values($required);
    }

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws InvalidTranslations
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Translations
    {
        if ($value === null) {
            return null;
        }

        return $this->parse(is_string($value) ? self::decode($value) : $value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws InvalidTranslations
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof Translations) {
            $value = $value->toArray();
        }

        return $this->parse($value)->toJson();
    }

    /**
     * Compare stored values regardless of key order, so jsonb reordering
     * does not mark the attribute dirty.
     */
    public function compare(Model $model, string $key, mixed $firstValue, mixed $secondValue): bool
    {
        return self::canonical($firstValue) === self::canonical($secondValue);
    }

    /**
     * @throws InvalidTranslations
     */
    private function parse(mixed $value): Translations
    {
        if (! is_array($value)) {
            throw new InvalidTranslations(InvalidTranslations::NOT_OBJECT);
        }

        return Translations::from($value, $this->required);
    }

    private static function decode(string $value): mixed
    {
        try {
            return json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidTranslations(InvalidTranslations::NOT_OBJECT);
        }
    }

    private static function canonical(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        if (is_array($value)) {
            ksort($value);
        }

        return $value;
    }
}
