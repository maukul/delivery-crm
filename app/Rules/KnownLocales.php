<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Validation\Validator;

/**
 * Rejects every key of a translations field that is not a content locale,
 * with the error on that key (`name.de`) rather than on the whole field.
 */
class KnownLocales implements ValidationRule, ValidatorAwareRule
{
    private Validator $validator;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        foreach (array_keys($value) as $locale) {
            if (! in_array($locale, config('app.locales'), true)) {
                $this->validator->errors()->add(
                    "{$attribute}.{$locale}",
                    __('translations.unknown_locale', ['locale' => $locale]),
                );
            }
        }
    }

    public function setValidator(Validator $validator): static
    {
        $this->validator = $validator;

        return $this;
    }
}
