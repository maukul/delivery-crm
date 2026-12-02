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
        Schema::create('fixture_countries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 2);
            TranslationsColumn::add($table, 'name');
            $table->text('secret_note')->nullable();
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        TranslationsColumn::constrain('fixture_countries', 'name');
        TrashColumns::constrain('fixture_countries');
        TrashColumns::uniqueWhileActive('fixture_countries', ['code']);
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_countries');
    }
};
