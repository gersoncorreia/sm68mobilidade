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
        Schema::table('rides', function (Blueprint $table) {
            if (!Schema::hasColumn('rides', 'asaas_payment_id')) {
                $table->string('asaas_payment_id', 100)->nullable()->index()->after('payment_status');
            }

            if (!Schema::hasColumn('rides', 'pix_copy_paste')) {
                $table->text('pix_copy_paste')->nullable()->after('asaas_payment_id');
            }

            if (!Schema::hasColumn('rides', 'pix_qr_code_base64')) {
                $table->longText('pix_qr_code_base64')->nullable()->after('pix_copy_paste');
            }

            if (!Schema::hasColumn('rides', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('completed_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rides', function (Blueprint $table) {
            $columns = array_filter([
                'asaas_payment_id',
                'pix_copy_paste',
                'pix_qr_code_base64',
                'paid_at',
            ], fn (string $column) => Schema::hasColumn('rides', $column));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
