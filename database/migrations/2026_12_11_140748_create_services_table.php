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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50);
            TranslationsColumn::add($table, 'name');
            $table->string('scope', 16);
            $table->foreignId('currency_id')->index()->constrained('currencies')->restrictOnDelete();
            $table->decimal('volumetric_factor', 7, 2);
            $table->boolean('show_in_widget')->default(false);
            $table->integer('position')->index();
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        DB::statement("ALTER TABLE services ADD CONSTRAINT services_code_format CHECK (code ~ '^[a-z][a-z0-9]*(-[a-z0-9]+)*$' AND char_length(code) BETWEEN 2 AND 50)");
        DB::statement("ALTER TABLE services ADD CONSTRAINT services_scope_known CHECK (scope IN ('domestic', 'international'))");
        DB::statement('ALTER TABLE services ADD CONSTRAINT services_volumetric_factor_range CHECK (volumetric_factor > 0 AND volumetric_factor <= 10000)');
        DB::statement('ALTER TABLE services ADD CONSTRAINT services_position_range CHECK (position BETWEEN 0 AND 9999)');

        TranslationsColumn::constrain('services', 'name');
        TrashColumns::constrain('services');
        TrashColumns::uniqueWhileActive('services', ['code']);
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
