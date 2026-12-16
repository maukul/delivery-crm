<?php

namespace App\Rules;

use App\Support\Database\Identifier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * The uk name is not taken by another active record of the same parent:
 * `lower(name->>'uk')` among rows outside the trash with the same scope
 * columns. Rule::unique cannot compare such expressions.
 *
 * Put it on the `uk` key of the name, after the request has trimmed it and
 * brought apostrophes to one form. When a scope value is not a whole
 * number the parent is invalid: that field reports its own error, so the
 * check is skipped.
 */
final readonly class UniqueGeoName implements ValidationRule
{
    /**
     * @param  array<string, mixed>  $scope  parent columns and their values from the input
     */
    public function __construct(
        private string $table,
        private array $scope = [],
        private ?int $ignoreId = null,
        private string $column = 'name',
    ) {
        Identifier::assertValid($table);
        Identifier::assertValid($column);

        foreach (array_keys($scope) as $scopeColumn) {
            Identifier::assertValid($scopeColumn);
        }
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $scope = array_map(self::id(...), $this->scope);

        if (! is_string($value) || in_array(null, $scope, true)) {
            return;
        }

        $taken = DB::table($this->table)
            ->whereNull('deleted_at')
            ->whereRaw("lower({$this->column}->>'uk') = lower(?)", [$value])
            ->where($scope)
            ->when($this->ignoreId !== null, fn ($query) => $query->where('id', '!=', $this->ignoreId))
            ->exists();

        if ($taken) {
            $fail('geo.unique_name')->translate(['name' => $value]);
        }
    }

    private static function id(mixed $value): ?int
    {
        return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : null;
    }
}
