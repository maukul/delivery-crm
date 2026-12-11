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
        Schema::create('delivery_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10);
            TranslationsColumn::add($table, 'name');
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        DB::statement("ALTER TABLE delivery_types ADD CONSTRAINT delivery_types_code_format CHECK (code ~ '^[A-Z][A-Z0-9]{1,9}$')");

        TranslationsColumn::constrain('delivery_types', 'name');
        TrashColumns::constrain('delivery_types');
        TrashColumns::uniqueWhileActive('delivery_types', ['code']);
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_types');
    }
};
