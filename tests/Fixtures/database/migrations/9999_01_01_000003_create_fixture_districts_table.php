<?php

use App\Support\Database\TrashColumns;
use App\Support\Translations\TranslationsColumn;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixture_districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_region_id')->index()->constrained('fixture_regions')->restrictOnDelete();
            TranslationsColumn::add($table, 'name');
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        TranslationsColumn::constrain('fixture_districts', 'name');
        TrashColumns::constrain('fixture_districts');
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_districts');
    }
};
