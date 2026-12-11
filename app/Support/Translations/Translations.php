<?php

namespace App\Support\Translations;

use App\Rules\KnownLocales;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use JsonSerializable;
use Stringable;

/**
 * A validated set of content translations: locale => non-empty text.
 *
 * @implements Arrayable<string, string>
 */
final readonly class Translations implements Arrayable, Jsonable, JsonSerializable, Stringable
{
    /**
     * Characters trimmed from the edges of a translation; the database check
     * uses the same set.
     */
    public const WHITESPACE = " \t\n\r\v\f";

    public const FALLBACK_LOCALE = 'uk';

    /**
     * @param  array<string, string>  $values
     */
    private function __construct(private array $values) {}

    /**
     * Parse a value strictly, without trimming or dropping anything.
     *
     * @param  array<mixed>  $value
     * @param  list<string>  $required
     *
     * @throws InvalidTranslations
     */
    public static function from(array $value, array $required = [self::FALLBACK_LOCALE]): self
    {
        if ($value !== [] && array_is_list($value)) {
            throw new InvalidTranslations(InvalidTranslations::NOT_OBJECT);
        }

        $locales = self::locales();

        foreach ($value as $locale => $text) {
            if (! in_array($locale, $locales, true)) {
                throw new InvalidTranslations(InvalidTranslations::UNKNOWN_LOCALE, (string) $locale);
            }

            if (! is_string($text)) {
                throw new InvalidTranslations(InvalidTranslations::NOT_STRING, $locale);
            }

            if (trim($text, self::WHITESPACE) === '') {
                throw new InvalidTranslations(InvalidTranslations::EMPTY_VALUE, $locale);
            }
        }

        foreach (array_unique([self::FALLBACK_LOCALE, ...$required]) as $locale) {
            if (! array_key_exists($locale, $value)) {
                throw new InvalidTranslations(InvalidTranslations::MISSING_REQUIRED, $locale);
            }
        }

        $ordered = array_intersect_key(array_flip($locales), $value);

        return new self(array_replace($ordered, $value));
    }

    /**
     * Form Request rules for a translations field. A nullable field may be
     * left empty, but once any translation is filled the required locales
     * must be filled too.
     *
     * @param  list<string>  $required
     * @return array<string, list<mixed>>
     */
    public static function rules(string $attribute, array $required = [self::FALLBACK_LOCALE], int $max = 255, bool $nullable = false): array
    {
        $required = [self::FALLBACK_LOCALE, ...$required];
        $rules = [$attribute => [$nullable ? 'nullable' : 'required', 'array', new KnownLocales]];
        $requiredRule = $nullable ? "required_with:{$attribute}" : 'required';

        foreach (self::locales() as $locale) {
            $rules["{$attribute}.{$locale}"] = [
                in_array($locale, $required, true) ? $requiredRule : 'nullable',
                'string',
                "max:{$max}",
            ];
        }

        return $rules;
    }

    /**
     * Trim request input and drop empty translations; validation handles the rest.
     */
    public static function normalize(mixed $input): mixed
    {
        if (! is_array($input)) {
            return $input;
        }

        $normalized = [];

        foreach ($input as $locale => $text) {
            if (is_string($text)) {
                $text = trim($text, self::WHITESPACE);
            }

            if ($text === null || $text === '') {
                continue;
            }

            $normalized[$locale] = $text;
        }

        return $normalized;
    }

    /**
     * The text in the given locale (the interface locale by default), or in uk.
     */
    public function get(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $this->values[$locale] ?? $this->values[self::FALLBACK_LOCALE];
    }

    public function has(string $locale): bool
    {
        return array_key_exists($locale, $this->values);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->values;
    }

    /**
     * @return array<string, string>
     */
    public function jsonSerialize(): array
    {
        return $this->values;
    }

    /**
     * @param  int  $options
     */
    public function toJson($options = 0): string
    {
        return json_encode($this->values, $options | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function __toString(): string
    {
        return $this->get();
    }

    /**
     * @return list<string>
     */
    private static function locales(): array
    {
        return config('app.locales');
    }
}
