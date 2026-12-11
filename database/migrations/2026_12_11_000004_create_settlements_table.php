<?php

use App\Support\Database\TrashColumns;
use App\Support\Translations\TranslationsColumn;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->index()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('region_id')->nullable()->index();
            $table->unsignedBigInteger('district_id')->nullable()->index();
            TranslationsColumn::add($table, 'name');
            TranslationsColumn::add($table, 'kind', nullable: true);
            TranslationsColumn::add($table, 'kind_short', nullable: true);
            $table->timestampsTz();
            TrashColumns::add($table);

            // The region belongs to the country and the district to the region.
            // Checked at commit, so a transfer may move the parent first.
            $table->foreign(['region_id', 'country_id'])
                ->references(['id', 'country_id'])
                ->on('regions')
                ->restrictOnDelete()
                ->deferrable()
                ->initiallyImmediate(false);
            $table->foreign(['district_id', 'region_id'])
                ->references(['id', 'region_id'])
                ->on('districts')
                ->restrictOnDelete()
                ->deferrable()
                ->initiallyImmediate(false);
        });

        DB::statement('ALTER TABLE settlements ADD CONSTRAINT settlements_district_needs_region_check CHECK (district_id IS NULL OR region_id IS NOT NULL)');
        TranslationsColumn::constrain('settlements', 'name');
        TranslationsColumn::constrain('settlements', 'kind', searchable: false);
        TranslationsColumn::constrain('settlements', 'kind_short', searchable: false);
        TrashColumns::constrain('settlements');

        // The same name is a duplicate in the same district, in the region
        // outside districts, and in the country outside regions.
        TrashColumns::uniqueExpressionWhileActive('settlements', ['district_id', "lower(name->>'uk')"], 'district_id IS NOT NULL');
        TrashColumns::uniqueExpressionWhileActive('settlements', ['region_id', "lower(name->>'uk')"], 'district_id IS NULL AND region_id IS NOT NULL');
        TrashColumns::uniqueExpressionWhileActive('settlements', ['country_id', "lower(name->>'uk')"], 'region_id IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('settlements');
    }
};
