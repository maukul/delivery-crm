<?php

use App\Models\Geo\Settlement;
use App\Models\Geo\Street;
use App\Support\Translations\TranslationSearch;
use Illuminate\Support\Facades\DB;

it('gives the same pages whether matches are sorted after the search or read in order', function (string $direction) {
    app()->setLocale('uk');
    $settlements = Settlement::factory()->count(3)->create();

    foreach ($settlements as $settlement) {
        foreach (['Шевченка', 'Нова Шевченка', 'Лесі Українки'] as $name) {
            Street::factory()->for($settlement)->create(['name' => ['uk' => $name]]);
        }
    }

    Street::query()->where('name->uk', 'Шевченка')->firstOrFail()->delete();

    $pages = function (int $sortAfterUpTo) use ($direction): array {
        $query = TranslationSearch::whereContains(Street::query(), 'name', 'шевч')->with('settlement');
        $ids = [];

        foreach ([1, 2, 3] as $page) {
            request()->merge(['page' => $page]);
            $items = TranslationSearch::paginate($query->clone(), 'name', $direction, 2, $sortAfterUpTo);
            expect($items->total())->toBe(5)
                ->and($items->every(fn (Street $street) => $street->relationLoaded('settlement')))->toBeTrue();
            $ids[] = $items->pluck('id')->all();
        }

        return $ids;
    };

    DB::enableQueryLog();
    $sortedAfter = $pages(5);
    expect(DB::getQueryLog()[1]['query'])->toContain('from (select');

    DB::flushQueryLog();
    $readInOrder = $pages(4);
    expect(DB::getQueryLog()[1]['query'])->not->toContain('from (select');

    expect($sortedAfter)->toBe($readInOrder)
        ->and(array_map(count(...), $sortedAfter))->toBe([2, 2, 1]);
})->with(['asc', 'desc']);
