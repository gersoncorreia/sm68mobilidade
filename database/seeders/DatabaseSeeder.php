<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Driver;
use App\Models\PricingRule;
use App\Models\Coupon;
use App\Models\CommercialAd;
use App\Models\Ride;
use App\Models\WalletTransaction;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Administrador Padrão
        $admin = User::firstOrCreate(
            ['email' => 'admin@sm68mobilidade.com.br'],
            [
                'name' => 'Administrador Central',
                'phone' => '+5568999990000',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        // 2. Passageiros Exemplo (Homem e Mulher)
        $passengerGerson = User::updateOrCreate(
            ['email' => 'gerson@sm68.com'],
            [
                'name' => 'Gerson Lima',
                'phone' => '+5568999991101',
                'password' => Hash::make('12345678'),
                'role' => 'passenger',
                'status' => 'active',
            ]
        );

        $passenger = User::updateOrCreate(
            ['email' => 'marina@sm68.com'],
            [
                'name' => 'Marina Albuquerque',
                'phone' => '+5568999991102',
                'password' => Hash::make('12345678'),
                'role' => 'passenger',
                'status' => 'active',
            ]
        );

        // 3. Motorista Exemplo 1 — Homem (Eco Híbrido)
        $driverUser = User::updateOrCreate(
            ['email' => 'carlos@sm68.com'],
            [
                'name' => 'Carlos Silva',
                'phone' => '+5568999992201',
                'password' => Hash::make('12345678'),
                'role' => 'driver',
                'status' => 'active',
            ]
        );

        $driver = Driver::updateOrCreate(
            ['user_id' => $driverUser->id],
            [
                'gender' => 'male',
                'propulsion_type' => 'hybrid',
                'cnh_number' => 'SM68CNH0001',
                'crlv_number' => 'SM68CRLV001',
                'vehicle_model' => 'Toyota Corolla Hybrid',
                'vehicle_plate' => 'SM6-8101',
                'vehicle_color' => 'Prata Metálico',
                'vehicle_year' => 2025,
                'category' => 'eco_hibrido',
                'is_approved' => true,
                'is_online' => true,
                'current_lat' => -9.9752,
                'current_lng' => -67.8248,
                'rating_avg' => 4.95,
                'total_rides_count' => 1284,
                'wallet_balance_cents' => 34580, // R$ 345,80
            ]
        );

        // 3.1. Motorista Exemplo 2 — Mulher (68 Elas / 100% Elétrico)
        $femaleDriverUser = User::updateOrCreate(
            ['email' => 'camila@sm68.com'],
            [
                'name' => 'Camila Santos',
                'phone' => '+5568999992202',
                'password' => Hash::make('12345678'),
                'role' => 'driver',
                'status' => 'active',
            ]
        );

        Driver::updateOrCreate(
            ['user_id' => $femaleDriverUser->id],
            [
                'gender' => 'female',
                'propulsion_type' => 'electric',
                'cnh_number' => 'SM68CNH0002',
                'crlv_number' => 'SM68CRLV002',
                'vehicle_model' => 'BYD Dolphin Mini (100% Elétrico)',
                'vehicle_plate' => 'SM6-8202',
                'vehicle_color' => 'Branco Pérola',
                'vehicle_year' => 2026,
                'category' => 'eco_mulher',
                'is_approved' => true,
                'is_online' => true,
                'current_lat' => -9.9718,
                'current_lng' => -67.8215,
                'rating_avg' => 5.00,
                'total_rides_count' => 412,
                'wallet_balance_cents' => 52000, // R$ 520,00
            ]
        );

        // 4. Regras de Preço — Desativa categorias legadas e padroniza as 4 categorias oficiais Eco
        PricingRule::whereIn('category', ['pop', 'comfort', 'moto'])->update(['is_active' => false]);

        $rules = [
            [
                'category' => 'eco_eletrico',
                'name' => 'Eco Elétrico',
                'description' => '100% Elétrico (BEV) • Emissão Zero',
                'icon_type' => 'electric',
                'propulsion_type' => 'electric',
                'requires_female_driver' => false,
                'min_distance_km' => 3.0,
                'min_fare_cents' => 1000,
                'base_fare_cents' => 500,
                'per_km_cents' => 220,
                'per_minute_cents' => 30,
                'platform_fee_percent' => 15.00,
                'is_active' => true,
            ],
            [
                'category' => 'eco_mulher',
                'name' => '68 Elas (Eco Mulher)',
                'description' => 'Exclusivo de mulher para mulher',
                'icon_type' => 'female',
                'propulsion_type' => 'electric',
                'requires_female_driver' => true,
                'min_distance_km' => 3.0,
                'min_fare_cents' => 1000,
                'base_fare_cents' => 500,
                'per_km_cents' => 220,
                'per_minute_cents' => 30,
                'platform_fee_percent' => 15.00,
                'is_active' => true,
            ],
            [
                'category' => 'eco_hibrido',
                'name' => 'Eco Híbrido',
                'description' => 'Veículo Híbrido (HEV) • Conforto e Economia',
                'icon_type' => 'hybrid',
                'propulsion_type' => 'hybrid',
                'requires_female_driver' => false,
                'min_distance_km' => 3.0,
                'min_fare_cents' => 1200,
                'base_fare_cents' => 600,
                'per_km_cents' => 260,
                'per_minute_cents' => 35,
                'platform_fee_percent' => 15.00,
                'is_active' => true,
            ],
            [
                'category' => 'eco_black',
                'name' => 'Eco Black',
                'description' => 'Executivo Premium Elétrico/Híbrido',
                'icon_type' => 'black',
                'propulsion_type' => 'electric',
                'requires_female_driver' => false,
                'min_distance_km' => 3.0,
                'min_fare_cents' => 1600,
                'base_fare_cents' => 800,
                'per_km_cents' => 340,
                'per_minute_cents' => 45,
                'platform_fee_percent' => 18.00,
                'is_active' => true,
            ],
        ];

        foreach ($rules as $rule) {
            PricingRule::updateOrCreate(
                ['category' => $rule['category'], 'city' => 'Rio Branco'],
                $rule
            );
        }

        // 5. Cupons
        Coupon::firstOrCreate(
            ['code' => 'PRIMEIRA10'],
            [
                'discount_type' => 'percentage',
                'discount_value' => 15,
                'max_discount_cents' => 1000,
                'usage_limit' => 500,
                'times_used' => 34,
                'is_active' => true,
            ]
        );

        Coupon::firstOrCreate(
            ['code' => 'SM68VIP'],
            [
                'discount_type' => 'fixed_amount',
                'discount_value' => 500, // R$ 5,00
                'usage_limit' => 200,
                'times_used' => 12,
                'is_active' => true,
            ]
        );

        // 6. Anúncios Comerciais
        CommercialAd::firstOrCreate(
            ['title' => 'Abasteça com 10% de Desconto'],
            [
                'partner_name' => 'Posto Auto Acre',
                'description' => 'Desconto exclusivo para motoristas e passageiros parceiros da plataforma.',
                'cta_label' => 'Pegar Cupom',
                'cta_url' => 'https://exemplo.com.br/posto',
                'badge_text' => 'Combustível',
                'is_active' => true,
            ]
        );

        // 7. Corrida Ativa e Recente para visualização no Dashboard
        $ride = Ride::firstOrCreate(
            ['passenger_id' => $passenger->id, 'driver_id' => $driver->id],
            [
                'category' => 'comfort',
                'origin_address' => 'Av. Ceará, 1200 - Centro, Rio Branco - AC',
                'origin_lat' => -9.97499,
                'origin_lng' => -67.8243,
                'destination_address' => 'Via Verde Shopping - Rio Branco - AC',
                'destination_lat' => -9.95420,
                'destination_lng' => -67.84110,
                'distance_meters' => 5400,
                'estimated_duration_seconds' => 720,
                'fare_cents' => 2850,
                'driver_earnings_cents' => 2422,
                'platform_fee_cents' => 428,
                'payment_method' => 'pix',
                'payment_status' => 'paid',
                'status' => 'completed',
                'requested_at' => now()->subMinutes(30),
                'accepted_at' => now()->subMinutes(28),
                'started_at' => now()->subMinutes(25),
                'completed_at' => now()->subMinutes(12),
            ]
        );

        // Transação correspondente
        WalletTransaction::firstOrCreate(
            ['ride_id' => $ride->id, 'driver_id' => $driver->id],
            [
                'type' => 'ride_earning',
                'amount_cents' => 2422,
                'description' => 'Repasse referente à corrida #' . $ride->id,
            ]
        );
    }
}
