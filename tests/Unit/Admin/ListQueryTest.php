<?php

use App\Support\Admin\ListQuery;
use Illuminate\Http\Request;

/**
 * The list query of an address with these parameters.
 *
 * @param  array<string, mixed>  $parameters
 */
function listQuery(array $parameters): ListQuery
{
    return ListQuery::fromRequest(
        Request::create('/admin/things', 'GET', $parameters),
        sortable: ['name', 'code'],
        filters: ['scope' => ['domestic', 'international'], 'currency' => null],
    );
}

it('reads the search, sort, direction and filters', function () {
    $query = listQuery([
        'search' => 'експ',
        'sort' => 'code',
        'direction' => 'desc',
        'filter' => ['scope' => 'domestic', 'currency' => ' 7 '],
    ]);

    expect($query->search)->toBe('експ')
        ->and($query->sort)->toBe('code')
        ->and($query->direction)->toBe('desc')
        ->and($query->filter)->toBe(['scope' => 'domestic', 'currency' => '7'])
        ->and($query->filter('scope'))->toBe('domestic');
});

it('falls back to no search, the default order and no filters', function () {
    $query = listQuery([]);

    expect($query->search)->toBe('')
        ->and($query->sort)->toBeNull()
        ->and($query->direction)->toBe('asc')
        ->and($query->filter)->toBe(['scope' => null, 'currency' => null])
        ->and($query->activeFilterCount())->toBe(0);
});

it('ignores values the list does not know', function (array $parameters) {
    $query = listQuery($parameters);

    expect($query->search)->toBe('')
        ->and($query->sort)->toBeNull()
        ->and($query->direction)->toBe('asc')
        ->and($query->filter)->toBe(['scope' => null, 'currency' => null]);
})->with([
    'unknown sort and direction' => [['sort' => 'secret', 'direction' => 'sideways']],
    'arrays instead of strings' => [['search' => ['x'], 'sort' => ['name'], 'filter' => ['scope' => ['domestic'], 'currency' => ['7']]]],
    'a value outside the allowed ones' => [['filter' => ['scope' => 'local']]],
    'an empty value' => [['filter' => ['currency' => '   ']]],
    'a filter that is not a list' => [['filter' => 'scope']],
]);

it('keeps the direction only with a known sort', function () {
    expect(listQuery(['direction' => 'desc'])->direction)->toBe('asc');
});

it('counts the filters in effect', function () {
    expect(listQuery(['filter' => ['scope' => 'international', 'currency' => '3', 'other' => 'x']])->activeFilterCount())->toBe(2);
});
