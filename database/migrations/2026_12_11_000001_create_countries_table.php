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
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->char('code', 2);
            TranslationsColumn::add($table, 'name');
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        DB::statement("ALTER TABLE countries ADD CONSTRAINT countries_code_format_check CHECK (code ~ '^[A-Z]{2}$')");
        TranslationsColumn::constrain('countries', 'name');
        TrashColumns::constrain('countries');
        TrashColumns::uniqueWhileActive('countries', ['code']);
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
