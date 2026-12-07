<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('commercial_ads')) {
            return;
        }

        Schema::table('commercial_ads', function (Blueprint $table) {
            if (!Schema::hasColumn('commercial_ads', 'badge_label')) {
                $table->string('badge_label', 40)->default('PARCEIRO');
            }

            if (!Schema::hasColumn('commercial_ads', 'target_url')) {
                $table->string('target_url', 500)->nullable();
            }

            if (!Schema::hasColumn('commercial_ads', 'audience')) {
                $table->string('audience', 20)->default('all');
            }

            if (!Schema::hasColumn('commercial_ads', 'accent_color_hex')) {
                $table->string('accent_color_hex', 20)->default('#00D68F');
            }

            if (!Schema::hasColumn('commercial_ads', 'impressions_count')) {
                $table->unsignedBigInteger('impressions_count')->default(0);
            }

            if (!Schema::hasColumn('commercial_ads', 'clicks_count')) {
                $table->unsignedBigInteger('clicks_count')->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('commercial_ads')) {
            return;
        }

        Schema::table('commercial_ads', function (Blueprint $table) {
            $columns = array_filter([
                'badge_label',
                'target_url',
                'audience',
                'accent_color_hex',
                'impressions_count',
                'clicks_count',
            ], fn (string $column) => Schema::hasColumn('commercial_ads', $column));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
