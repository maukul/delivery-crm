<?php

namespace App\Http\Requests\Concerns;

use App\Support\Translations\Translations;

/**
 * Brings decimal fields to one written form before validation.
 *
 * Forms send numbers both as JSON numbers and as typed text. A JSON number
 * becomes its shortest exact decimal text, so 0.000001 stays "0.000001"
 * instead of "1.0E-6" and no extra digits appear or vanish. Typed text loses
 * the spaces around it and between groups of digits, and its decimal comma
 * becomes a dot. Anything else stays as it is for the rules to reject.
 */
trait NormalizesNumbers
{
    /**
     * Call from prepareForValidation() with the fields that hold numbers.
     *
     * @param  list<string>  $fields
     */
    protected function normalizeNumbers(array $fields): void
    {
        foreach ($fields as $field) {
            if ($this->has($field)) {
                $this->merge([$field => $this->normalizeNumber($this->input($field))]);
            }
        }
    }

    private function normalizeNumber(mixed $value): mixed
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return $this->floatToDecimal($value);
        }

        if (! is_string($value)) {
            return $value;
        }

        $text = trim($value, Translations::WHITESPACE);
        $text = (string) preg_replace('/(?<=\d)[\s\x{00A0}\x{202F}]+(?=\d)/u', '', $text);

        return str_replace(',', '.', $text);
    }

    /**
     * The shortest decimal text that reads back as the same float.
     */
    private function floatToDecimal(float $value): string
    {
        if (! is_finite($value)) {
            return (string) $value;
        }

        $shortest = var_export($value, true);

        if (preg_match('/^-?\d+(?:\.(\d+))?E([+-]\d+)$/', $shortest, $parts) === 1) {
            $decimals = max(0, strlen($parts[1]) - (int) $parts[2]);
            $shortest = number_format($value, $decimals, '.', '');
        }

        return str_contains($shortest, '.') ? rtrim(rtrim($shortest, '0'), '.') : $shortest;
    }
}
