<?php

use App\Models\Concerns\UsesTimestampTz;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

it('runs the application in the kyiv timezone', function () {
    expect(config('app.timezone'))->toBe('Europe/Kyiv');
});

it('keeps the moment when a timestamp is written and read back', function (string $utc, string $expectedOffset) {
    Schema::create('timezone_probes', function (Blueprint $table) {
        $table->id();
        $table->timestampTz('happened_at');
    });

    $model = new class extends Model
    {
        use UsesTimestampTz;

        protected $table = 'timezone_probes';

        public $timestamps = false;

        protected $guarded = [];

        protected function casts(): array
        {
            return ['happened_at' => 'datetime'];
        }
    };

    $moment = Carbon::parse($utc, 'UTC')->setTimezone(config('app.timezone'));

    $saved = $model->newQuery()->create(['happened_at' => $moment]);
    $read = $model->newQuery()->findOrFail($saved->getKey());

    expect($read->happened_at->getTimestamp())->toBe($moment->getTimestamp())
        ->and($read->happened_at->format('P'))->toBe($expectedOffset);
})->with([
    'spring forward (AC-09)' => ['2026-03-29 02:30:00', '+03:00'],
    'autumn back, first 03:30' => ['2026-10-25 00:30:00', '+03:00'],
    'autumn back, second 03:30' => ['2026-10-25 01:30:00', '+02:00'],
]);
