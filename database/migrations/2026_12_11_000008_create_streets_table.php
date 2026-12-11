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
        Schema::create('streets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('settlement_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('street_type_id')->nullable()->index()->constrained()->restrictOnDelete();
            TranslationsColumn::add($table, 'name');
            $table->string('postal_code', 10)->nullable();
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        DB::statement("ALTER TABLE streets ADD CONSTRAINT streets_postal_code_format_check CHECK (postal_code ~ '^[0-9A-Z][0-9A-Z -]{0,8}[0-9A-Z]$')");
        TranslationsColumn::constrain('streets', 'name');
        TrashColumns::constrain('streets');

        // Streets without a type are the same type as each other.
        TrashColumns::uniqueExpressionWhileActive('streets', ['settlement_id', 'street_type_id', "lower(name->>'uk')"], nullsNotDistinct: true);
    }

    public function down(): void
    {
        Schema::dropIfExists('streets');
    }
};
