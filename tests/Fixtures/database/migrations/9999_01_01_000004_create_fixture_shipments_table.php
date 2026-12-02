<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixture_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_country_id')->index()->constrained('fixture_countries')->restrictOnDelete();
            $table->foreignId('fixture_region_id')->nullable()->index()->constrained('fixture_regions')->restrictOnDelete();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_shipments');
    }
};
