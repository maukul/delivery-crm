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
        Schema::create('street_types', function (Blueprint $table) {
            $table->id();
            TranslationsColumn::add($table, 'name');
            TranslationsColumn::add($table, 'short_name');
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        TranslationsColumn::constrain('street_types', 'name');
        TranslationsColumn::constrain('street_types', 'short_name', searchable: false);
        TrashColumns::constrain('street_types');
        TrashColumns::uniqueExpressionWhileActive('street_types', ["lower(name->>'uk')"]);
        TrashColumns::uniqueExpressionWhileActive('street_types', ["lower(short_name->>'uk')"]);
    }

    public function down(): void
    {
        Schema::dropIfExists('street_types');
    }
};
