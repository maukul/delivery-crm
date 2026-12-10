<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixture_countries', function (Blueprint $table) {
            $table->decimal('area', 12, 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fixture_countries', function (Blueprint $table) {
            $table->dropColumn('area');
        });
    }
};
