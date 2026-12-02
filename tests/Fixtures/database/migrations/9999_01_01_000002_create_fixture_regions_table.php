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
        Schema::create('fixture_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_country_id')->index()->constrained('fixture_countries')->restrictOnDelete();
            $table->string('code');
            TranslationsColumn::add($table, 'name');
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        TranslationsColumn::constrain('fixture_regions', 'name', required: ['uk', 'en']);
        TrashColumns::constrain('fixture_regions');
        TrashColumns::uniqueWhileActive('fixture_regions', ['fixture_country_id', 'code']);
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_regions');
    }
};
