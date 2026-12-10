<?php

use Illuminate\Support\Facades\DB;

/**
 * The queries one request to the trash runs.
 *
 * @return list<string>
 */
function trashQueries(TrashEntity $entity): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    test()->get($entity->url('trash'))->assertOk();

    DB::disableQueryLog();

    return array_column(DB::getQueryLog(), 'query');
}

it('runs the same queries for a page of 5 and of 25 records', function (TrashEntity $entity) {
    foreach (range(1, 5) as $ignored) {
        $entity->createTrashed();
    }

    $fewRecords = trashQueries($entity);

    foreach (range(1, 20) as $ignored) {
        $entity->createTrashed();
    }

    expect(trashQueries($entity))->toBe($fewRecords);
})->with('trash entities');
