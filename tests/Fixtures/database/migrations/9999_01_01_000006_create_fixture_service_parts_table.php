<?php

use App\Support\Database\TrashColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixture_service_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->index()->constrained('services')->restrictOnDelete();
            $table->timestampsTz();
            TrashColumns::add($table);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixture_service_parts');
    }
};
