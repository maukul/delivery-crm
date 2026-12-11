<?php

use App\Actions\Trash\ForceDeleteFromTrash;
use App\Actions\Trash\MoveToTrash;
use App\Actions\Trash\RestoreFromTrash;
use App\Exceptions\TrashActionDenied;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\Models\District;
use Tests\Fixtures\Models\DistrictNote;

function districtWithNotes(int $count = 2): District
{
    $district = District::factory()->create();

    foreach (range(1, $count) as $number) {
        $district->notes()->create(['text' => "note {$number}"]);
    }

    return $district;
}

it('moves the parts to the trash and back with the record', function () {
    $district = districtWithNotes();

    app(MoveToTrash::class)->handle(District::class, $district->id);
    app(RestoreFromTrash::class)->handle(District::class, $district->id);

    expect($district->notes()->count())->toBe(2);
});

it('does not count the parts as references and deletes them with the record', function () {
    $district = districtWithNotes();
    $district->delete();

    app(ForceDeleteFromTrash::class)->handle(District::class, $district->id);

    expect(District::withTrashed()->find($district->id))->toBeNull()
        ->and(DistrictNote::query()->count())->toBe(0);
});

it('keeps the parts when the force delete is denied', function () {
    $district = districtWithNotes();
    $district->delete();
    Schema::create('fixture_district_visits', function (Blueprint $table) {
        $table->id();
        $table->foreignId('fixture_district_id')->constrained('fixture_districts')->restrictOnDelete();
    });
    DB::table('fixture_district_visits')->insert(['fixture_district_id' => $district->id]);

    expect(fn () => app(ForceDeleteFromTrash::class)->handle(District::class, $district->id))
        ->toThrow(TrashActionDenied::class);

    expect($district->notes()->count())->toBe(2)
        ->and(District::withTrashed()->find($district->id))->not->toBeNull();
});
