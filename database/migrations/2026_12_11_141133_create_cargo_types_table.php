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
        Schema::create('cargo_types', function (Blueprint $table) {
            $table->id();
            TranslationsColumn::add($table, 'name');
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        TranslationsColumn::constrain('cargo_types', 'name');
        TrashColumns::constrain('cargo_types');
    }

    public function down(): void
    {
        Schema::dropIfExists('cargo_types');
    }
};
