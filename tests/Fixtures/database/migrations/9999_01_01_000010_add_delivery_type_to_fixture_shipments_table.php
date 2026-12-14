<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixture_shipments', function (Blueprint $table) {
            $table->foreignId('delivery_type_id')->nullable()->index()->constrained('delivery_types')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fixture_shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_type_id');
        });
    }
};
