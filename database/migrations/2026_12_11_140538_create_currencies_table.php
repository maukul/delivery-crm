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
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->char('code', 3);
            TranslationsColumn::add($table, 'name');
            $table->decimal('rate', 12, 6);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('rate_changed_at')->useCurrent();
            $table->timestampsTz();
            TrashColumns::add($table);
        });

        DB::statement("ALTER TABLE currencies ADD CONSTRAINT currencies_code_format CHECK (code ~ '^[A-Z]{3}$')");
        DB::statement('ALTER TABLE currencies ADD CONSTRAINT currencies_rate_positive CHECK (rate > 0)');
        DB::statement("ALTER TABLE currencies ADD CONSTRAINT currencies_base_fixed CHECK (code <> 'UAH' OR (rate = 1 AND is_active AND deleted_at IS NULL))");

        TranslationsColumn::constrain('currencies', 'name');
        TrashColumns::constrain('currencies');
        TrashColumns::uniqueWhileActive('currencies', ['code']);
    }

    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};
