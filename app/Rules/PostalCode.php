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

    /**
     * Whether a normalized code has the format of the country, or of any
     * country when the country is not known.
     */
    public static function matches(string $code, ?string $countryCode): bool
    {
        $format = $countryCode === self::UKRAINE ? self::UKRAINIAN_FORMAT : self::GENERAL_FORMAT;

        return preg_match($format, $code) === 1;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('geo.postal_code.general')->translate();

            return;
        }

        if (! self::matches($value, $this->countryCode)) {
            $fail($this->countryCode === self::UKRAINE ? 'geo.postal_code.ukraine' : 'geo.postal_code.general')->translate();
        }
    }
}
