<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixture_shipments', function (Blueprint $table) {
            $table->foreignId('settlement_id')->nullable()->index()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fixture_shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('settlement_id');
        });
    }
};
