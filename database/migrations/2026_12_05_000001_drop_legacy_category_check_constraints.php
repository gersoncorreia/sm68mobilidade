<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE drivers DROP CONSTRAINT IF EXISTS drivers_category_check');
            DB::statement('ALTER TABLE drivers ALTER COLUMN category TYPE VARCHAR(50)');

            DB::statement('ALTER TABLE rides DROP CONSTRAINT IF EXISTS rides_category_check');
            DB::statement('ALTER TABLE rides ALTER COLUMN category TYPE VARCHAR(50)');

            DB::statement('ALTER TABLE pricing_rules DROP CONSTRAINT IF EXISTS pricing_rules_category_check');
            DB::statement('ALTER TABLE pricing_rules ALTER COLUMN category TYPE VARCHAR(50)');
        }
    }

    public function down(): void
    {
        // Sem reversão necessária: VARCHAR(50) suporta todas as categorias sustentáveis e legadas
    }
};
