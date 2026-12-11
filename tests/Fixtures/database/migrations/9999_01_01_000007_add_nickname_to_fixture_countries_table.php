<?php

use App\Support\Translations\TranslationsColumn;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixture_countries', function (Blueprint $table) {
            TranslationsColumn::add($table, 'nickname', nullable: true);
        });

        TranslationsColumn::constrain('fixture_countries', 'nickname', searchable: false);
    }

    public function down(): void
    {
        Schema::table('fixture_countries', function (Blueprint $table) {
            $table->dropColumn('nickname');
        });
    }
};
