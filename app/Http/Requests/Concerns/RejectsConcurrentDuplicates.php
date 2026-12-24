<?php

namespace App\Http\Requests\Concerns;

use Closure;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves what a form request has validated when another request may take the
 * same unique value between the check and the save.
 *
 * The database rejects the later save. The rules then run once more and
 * find the record that won, so the form gets its usual error.
 */
trait RejectsConcurrentDuplicates
{
    /**
     * Run the callback in a transaction. Ask for more attempts after a
     * deadlock only when it reads its records anew each time: a model saved
     * by a failed attempt takes itself for unchanged in the next one.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $save
     * @return TResult
     *
     * @throws ValidationException
     */
    public function saving(Closure $save, int $attempts = 1): mixed
    {
        try {
            return DB::transaction(fn () => $save(), $attempts);
        } catch (UniqueConstraintViolationException $exception) {
            $this->createDefaultValidator(app(Factory::class))->validate();

            throw $exception;
        }
    }
}
