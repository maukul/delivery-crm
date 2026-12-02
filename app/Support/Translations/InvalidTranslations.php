<?php

namespace App\Support\Translations;

use InvalidArgumentException;

/**
 * Thrown when a value is not a valid set of content translations.
 */
final class InvalidTranslations extends InvalidArgumentException
{
    public const UNKNOWN_LOCALE = 'unknown_locale';

    public const MISSING_REQUIRED = 'missing_required';

    public const EMPTY_VALUE = 'empty_value';

    public const NOT_STRING = 'not_string';

    public const NOT_OBJECT = 'not_object';

    public function __construct(public readonly string $reason, public readonly ?string $locale = null)
    {
        parent::__construct($locale === null
            ? "Invalid translations: {$reason}."
            : "Invalid translations: {$reason} for locale [{$locale}].");
    }
}
