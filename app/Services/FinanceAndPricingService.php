<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PricingRule;
use App\Models\Coupon;
use App\Models\WalletTransaction;
use App\Models\Driver;

class FinanceAndPricingService
{
    public function createPricing(array $data): PricingRule
    {
        return PricingRule::create([
            'city' => $data['city'] ?? 'Rio Branco',
            'category' => \Illuminate\Support\Str::slug($data['category'] ?? $data['name'], '_'),
            'name' => $data['name'] ?? 'Nova Categoria',
            'description' => $data['description'] ?? '',
            'icon_type' => $data['icon_type'] ?? 'electric',
            'propulsion_type' => $data['propulsion_type'] ?? 'electric',
            'requires_female_driver' => filter_var($data['requires_female_driver'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'base_fare_cents' => (int) (($data['base_fare'] ?? 5) * 100),
            'per_km_cents' => (int) (($data['per_km'] ?? 2.2) * 100),
            'per_minute_cents' => (int) (($data['per_minute'] ?? 0.3) * 100),
            'min_fare_cents' => (int) (($data['min_fare'] ?? 10) * 100),
            'min_distance_km' => (float) ($data['min_distance_km'] ?? 3.0),
            'platform_fee_percent' => (float) ($data['platform_fee_percent'] ?? 15.0),
            'is_active' => true,
        ]);
    }

    public function updatePricing(int $id, array $data): PricingRule
    {
        $rule = PricingRule::findOrFail($id);
        $updateData = [
            'base_fare_cents' => (int) ($data['base_fare'] * 100),
            'per_km_cents' => (int) ($data['per_km'] * 100),
            'per_minute_cents' => (int) ($data['per_minute'] * 100),
            'min_fare_cents' => (int) ($data['min_fare'] * 100),
            'platform_fee_percent' => (float) $data['platform_fee_percent'],
        ];

        if (isset($data['name'])) $updateData['name'] = $data['name'];
        if (isset($data['description'])) $updateData['description'] = $data['description'];
        if (isset($data['icon_type'])) $updateData['icon_type'] = $data['icon_type'];
        if (isset($data['propulsion_type'])) $updateData['propulsion_type'] = $data['propulsion_type'];
        if (isset($data['requires_female_driver'])) {
            $updateData['requires_female_driver'] = filter_var($data['requires_female_driver'], FILTER_VALIDATE_BOOLEAN);
        }
        if (isset($data['min_distance_km'])) {
            $updateData['min_distance_km'] = (float) $data['min_distance_km'];
        }
        if (isset($data['is_active'])) {
            $updateData['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        $rule->update($updateData);

        return $rule;
    }

    public function togglePricing(int $id): bool
    {
        $rule = PricingRule::findOrFail($id);
        $rule->is_active = !$rule->is_active;
        $rule->save();
        return $rule->is_active;
    }

    public function createCoupon(array $data): Coupon
    {
        return Coupon::create([
            'code' => strtoupper($data['code']),
            'discount_type' => $data['discount_type'],
            'discount_value' => ($data['discount_type'] === 'percentage') 
                ? (int) $data['discount_value'] 
                : (int) ($data['discount_value'] * 100),
            'usage_limit' => (int) $data['usage_limit'],
            'is_active' => true,
        ]);
    }

    public function toggleCoupon(int $id): bool
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->is_active = !$coupon->is_active;
        $coupon->save();

        return $coupon->is_active;
    }

    public function getFinancialOverview(): array
    {
        $transactions = WalletTransaction::with(['driver.user'])
            ->latest()
            ->take(30)
            ->get()
            ->map(function (WalletTransaction $t) {
                return [
                    'id' => $t->id,
                    'date' => $t->created_at->format('d/m/Y H:i'),
                    'driver' => $t->driver?->user?->name ?? 'Motorista',
                    'vehicle' => $t->driver?->vehicle_model ?? '-',
                    'description' => $t->description,
                    'type' => $t->type,
                    'amount' => 'R$ ' . number_format($t->amount_cents / 100, 2, ',', '.'),
                ];
            });

        $totalBalance = Driver::sum('wallet_balance_cents');

        return [
            'total_drivers_balance' => 'R$ ' . number_format($totalBalance / 100, 2, ',', '.'),
            'transactions' => $transactions,
        ];
    }
}
