<?php

namespace App\Http\Requests\Concerns;

use App\Support\Translations\Translations;

/**
 * Trims translation fields and drops empty translations before validation.
 *
 * The request lists its fields in `protected array $translationFields`.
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
        foreach ($this->translationFields as $field) {
            if ($this->has($field)) {
                $this->merge([$field => Translations::normalize($this->input($field))]);
            }
        }
    }
}
