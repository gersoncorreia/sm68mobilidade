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
        // 1. Ampliar a tabela de Usuários para suportar perfis de Mobilidade e UUID
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 25)->nullable()->unique()->after('email');
            $table->enum('role', ['admin', 'driver', 'passenger', 'support'])->default('passenger')->after('password');
            $table->enum('status', ['active', 'suspended', 'pending_approval'])->default('active')->after('role');
            $table->string('avatar_url', 255)->nullable()->after('status');
            $table->string('fcm_token', 255)->nullable()->after('avatar_url');
        });

        // 2. Motoristas (Drivers)
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('cnh_number', 30)->unique();
            $table->string('cnh_photo_path', 255)->nullable();
            $table->string('crlv_number', 30)->nullable();
            $table->string('crlv_photo_path', 255)->nullable();
            $table->string('vehicle_model', 80);
            $table->string('vehicle_plate', 15)->unique();
            $table->string('vehicle_color', 30);
            $table->integer('vehicle_year');
            $table->enum('category', ['pop', 'comfort', 'moto'])->default('pop');
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_online')->default(false);
            $table->decimal('current_lat', 10, 7)->nullable();
            $table->decimal('current_lng', 10, 7)->nullable();
            $table->decimal('rating_avg', 3, 2)->default(5.00);
            $table->integer('total_rides_count')->default(0);
            $table->bigInteger('wallet_balance_cents')->default(0);
            $table->timestamps();
        });

        // 3. Regras de Preço (Pricing Rules)
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('city', 100)->default('Rio Branco');
            $table->enum('category', ['pop', 'comfort', 'moto']);
            $table->bigInteger('base_fare_cents')->default(500); // R$ 5,00
            $table->bigInteger('per_km_cents')->default(220); // R$ 2,20
            $table->bigInteger('per_minute_cents')->default(30); // R$ 0,30
            $table->bigInteger('min_fare_cents')->default(800); // R$ 8,00
            $table->decimal('platform_fee_percent', 5, 2)->default(15.00); // 15%
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 4. Corridas (Rides)
        Schema::create('rides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('passenger_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->enum('category', ['pop', 'comfort', 'moto'])->default('pop');
            $table->text('origin_address');
            $table->decimal('origin_lat', 10, 7);
            $table->decimal('origin_lng', 10, 7);
            $table->text('destination_address');
            $table->decimal('destination_lat', 10, 7);
            $table->decimal('destination_lng', 10, 7);
            $table->integer('distance_meters')->default(0);
            $table->integer('estimated_duration_seconds')->default(0);
            $table->bigInteger('fare_cents')->default(0);
            $table->bigInteger('driver_earnings_cents')->default(0);
            $table->bigInteger('platform_fee_cents')->default(0);
            $table->enum('payment_method', ['pix', 'credit_card', 'cash', 'pos_machine', 'wallet'])->default('pix');
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');
            $table->enum('status', ['requested', 'searching', 'accepted', 'arrived', 'in_progress', 'completed', 'cancelled'])->default('requested');
            $table->enum('cancelled_by', ['passenger', 'driver', 'system'])->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // 5. Transações Financeiras da Carteira (Wallet Transactions)
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->foreignId('ride_id')->nullable()->constrained('rides')->nullOnDelete();
            $table->enum('type', ['ride_earning', 'platform_fee', 'withdrawal', 'bonus', 'topup']);
            $table->bigInteger('amount_cents');
            $table->string('description', 255);
            $table->timestamps();
        });

        // 6. Cupons de Desconto (Coupons)
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->enum('discount_type', ['percentage', 'fixed_amount'])->default('percentage');
            $table->integer('discount_value'); // 15 (%) ou 500 (R$ 5,00 em centavos)
            $table->bigInteger('max_discount_cents')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->integer('usage_limit')->default(100);
            $table->integer('times_used')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 7. Anúncios Comerciais Locais (Commercial Ads)
        Schema::create('commercial_ads', function (Blueprint $table) {
            $table->id();
            $table->string('partner_name', 120);
            $table->string('title', 160);
            $table->text('description');
            $table->string('cta_label', 60)->default('Ver Oferta');
            $table->string('cta_url', 255)->nullable();
            $table->string('badge_text', 50)->default('Parceiro');
            $table->string('image_url', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 8. Mensagens de Chat da Corrida (Ride Messages)
        Schema::create('ride_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_id')->constrained('rides')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('message');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ride_messages');
        Schema::dropIfExists('commercial_ads');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('rides');
        Schema::dropIfExists('pricing_rules');
        Schema::dropIfExists('drivers');
        
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role', 'status', 'avatar_url', 'fcm_token']);
        });
    }
};
