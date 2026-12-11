<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settlement_postal_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->constrained()->restrictOnDelete();
            $table->string('code', 10)->index();
            $table->boolean('is_primary');
            $table->unsignedSmallInteger('position');
            $table->timestampsTz();

            $table->unique(['settlement_id', 'code']);
        });

        DB::statement("ALTER TABLE settlement_postal_codes ADD CONSTRAINT settlement_postal_codes_code_format_check CHECK (code ~ '^[0-9A-Z][0-9A-Z -]{0,8}[0-9A-Z]$')");
        DB::statement('CREATE UNIQUE INDEX settlement_postal_codes_one_primary_unique ON settlement_postal_codes (settlement_id) WHERE is_primary');
    }

    public function down(): void
    {
        Schema::dropIfExists('settlement_postal_codes');
    }
};
