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
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->index()->constrained()->restrictOnDelete();
            TranslationsColumn::add($table, 'name');
            $table->timestampsTz();
            TrashColumns::add($table);

            // The target of the settlement key that keeps district and region together.
            $table->unique(['id', 'region_id']);
        });

        TranslationsColumn::constrain('districts', 'name');
        TrashColumns::constrain('districts');
        TrashColumns::uniqueExpressionWhileActive('districts', ['region_id', "lower(name->>'uk')"]);
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
