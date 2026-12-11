<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('position');
            $table->timestampsTz();
        });

        DB::statement('CREATE UNIQUE INDEX settlement_aliases_settlement_id_name_unique ON settlement_aliases (settlement_id, lower(name))');
        DB::statement('CREATE INDEX settlement_aliases_name_trgm ON settlement_aliases USING gin (lower(name) gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_aliases');
    }
};
