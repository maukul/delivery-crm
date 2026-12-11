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
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->index()->constrained()->restrictOnDelete();
            TranslationsColumn::add($table, 'name');
            $table->timestampsTz();
            TrashColumns::add($table);

            // The target of the settlement key that keeps region and country together.
            $table->unique(['id', 'country_id']);
        });

        TranslationsColumn::constrain('regions', 'name');
        TrashColumns::constrain('regions');
        TrashColumns::uniqueExpressionWhileActive('regions', ['country_id', "lower(name->>'uk')"]);
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
    }
};
