<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records that refer to delivery and cargo types, as waybills and
 * manifests will.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixture_dictionary_refs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_type_id')->nullable()->index()->constrained('delivery_types')->restrictOnDelete();
            $table->foreignId('cargo_type_id')->nullable()->index()->constrained('cargo_types')->restrictOnDelete();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_dictionary_refs');
    }
};
