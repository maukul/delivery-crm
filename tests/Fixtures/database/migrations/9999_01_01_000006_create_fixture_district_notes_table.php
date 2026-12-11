<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixture_district_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixture_district_id')->index()->constrained('fixture_districts')->restrictOnDelete();
            $table->string('text');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_district_notes');
    }
};
