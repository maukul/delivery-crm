<?php

namespace App\Rules;

use App\Models\Contracts\Selectable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * The chosen id is a record that may be selected, or the record the field
 * already holds, which stays valid after it goes to the trash or becomes
 * inactive.
 *
 * It goes after `bail` and `integer`, so the value is a whole number here.
 */
final readonly class SelectableRecord implements ValidationRule
{
    /**
     * @param  class-string<Model&Selectable>  $model
     */
    public function __construct(
        private string $model,
        private ?int $current = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || ! $this->isAvailable((int) $value)) {
            $fail('validation.selectable')->translate();
        }
    }

    private function isAvailable(int $id): bool
    {
        if ($id === $this->current) {
            /** @var Model $model */
            $model = new $this->model;

            return $model->newQueryWithoutScopes()->whereKey($id)->exists();
        }

        return $this->model::selectableQuery()->whereKey($id)->exists();
    }
}
