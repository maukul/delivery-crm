<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A postal code in the format of its country: five digits for Ukraine;
 * elsewhere 2–10 Latin capitals, digits, spaces and hyphens that start and
 * end with a letter or digit. Input goes through normalize() first.
 */
class PostalCode implements ValidationRule
{
    public const UKRAINE = 'UA';

    private const UKRAINIAN_FORMAT = '/^[0-9]{5}$/';

    private const GENERAL_FORMAT = '/^[0-9A-Z][0-9A-Z -]{0,8}[0-9A-Z]$/';

    /**
     * @param  string|null  $countryCode  ISO code of the country of the settlement,
     *                                    null when it is not known yet
     */
    public function __construct(private readonly ?string $countryCode) {}

    /**
     * Trim the code and write its letters in capitals.
     */
    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('geo.postal_code.general')->translate();

            return;
        }

        if ($this->countryCode === self::UKRAINE) {
            if (preg_match(self::UKRAINIAN_FORMAT, $value) !== 1) {
                $fail('geo.postal_code.ukraine')->translate();
            }

            return;
        }

        if (preg_match(self::GENERAL_FORMAT, $value) !== 1) {
            $fail('geo.postal_code.general')->translate();
        }
    }
}
