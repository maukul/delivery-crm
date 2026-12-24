<?php

namespace App\Support\Geo;

use Closure;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Serializes checks of settlement duplicates within a country until the
 * transaction ends, without locking rows other writers need.
 */
final class CountryLock
{
    /**
     * The first key of the advisory lock, which keeps these locks apart
     * from any other advisory locks of the application.
     */
    private const NAMESPACE = 3001;

    /**
     * Lock the countries in ascending order, so two transfers between the
     * same countries never wait for each other.
     *
     * @throws LogicException outside a transaction
     */
    public static function forCountries(int ...$ids): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Country locks last until the transaction ends; open one first.');
        }

        $ids = array_values(array_unique($ids));
        sort($ids);

        foreach ($ids as $id) {
            DB::select('select pg_advisory_xact_lock(?, ?)', [self::NAMESPACE, $id]);
        }
    }

    /**
     * Lock the countries the callback reads from the database, and read them
     * again once locked: a record may have moved to another country while
     * this transaction waited. Those are locked too, out of order, so give
     * the transaction attempts for a deadlock.
     *
     * @param  Closure(): list<int>  $countries
     */
    public static function forCurrentCountries(Closure $countries): void
    {
        $locked = [];

        while (($missing = array_diff($countries(), $locked)) !== []) {
            self::forCountries(...$missing);
            $locked = [...$locked, ...$missing];
        }
    }
}
