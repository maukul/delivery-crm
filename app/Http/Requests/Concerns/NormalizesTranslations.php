<?php

namespace App\Http\Requests\Concerns;

use App\Support\Translations\Translations;

/**
 * Trims translation fields and drops empty translations before validation.
 *
 * The request lists its fields in `protected array $translationFields`.
 * Fields that may stay empty are also listed in
 * `protected array $nullableTranslationFields`: with no translation left
 * they become null. A request may override normalizeText() to clean each
 * text further, for example to unify apostrophes.
 */
trait NormalizesTranslations
{
    protected function prepareForValidation(): void
    {
        $this->normalizeTranslations();
    }

    /**
     * Call from prepareForValidation() when the request overrides it.
     */
    protected function normalizeTranslations(): void
    {
        $nullable = property_exists($this, 'nullableTranslationFields') ? $this->nullableTranslationFields : [];

        foreach ($this->translationFields as $field) {
            if (! $this->has($field)) {
                continue;
            }

            $value = $this->input($field);

            if (is_array($value)) {
                $value = array_map(fn (mixed $text): mixed => is_string($text) ? $this->normalizeText($text) : $text, $value);
            }

            $value = Translations::normalize($value);

            if (in_array($field, $nullable, true) && ($value === [] || $value === null)) {
                $value = null;
            }

            $this->merge([$field => $value]);
        }
    }

    /**
     * Clean one translation text before trimming; unchanged by default.
     */
    protected function normalizeText(string $text): string
    {
        return $text;
    }
}
