<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PricingRule;
use App\Models\Coupon;
use App\Models\Ride;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PassengerRideService
{
    /**
     * Calcula a estimativa com base na distância, tempo e categorias disponíveis
     */
    public function estimateFare(
        float $originLat,
        float $originLng,
        float $destinationLat,
        float $destinationLng,
        ?string $couponCode = null
    ): array {
        // Cálculo da distância geodésica (Haversine) em KM
        $distanceKm = $this->calculateHaversineDistance($originLat, $originLng, $destinationLat, $destinationLng);
        
        // Estima duração média no trânsito (média de 30 km/h na cidade)
        $durationMinutes = max(3, (int) round(($distanceKm / 30) * 60));

        // Busca regras ativas
        $rules = PricingRule::where('is_active', true)->get();

        // Validação de Cupom se fornecido
        $discountPercent = 0;
        $fixedDiscountCents = 0;
        if ($couponCode) {
            $coupon = Coupon::where('code', strtoupper($couponCode))->where('is_active', true)->first();
            if ($coupon) {
                if ($coupon->discount_type === 'percentage') {
                    $discountPercent = $coupon->discount_value;
                } else {
                    $fixedDiscountCents = $coupon->discount_value;
                }
            }
        }

        $categories = $rules->map(function ($rule) use ($distanceKm, $durationMinutes, $discountPercent, $fixedDiscountCents) {
            $minDistance = (float) ($rule->min_distance_km ?? 3.0);
            
            // Se a distância for até o limite mínimo contratado (ex: até 3 km), cobra apenas o valor mínimo
            if ($distanceKm <= $minDistance) {
                $fareCents = $rule->min_fare_cents;
            } else {
                // Acima do limite mínimo: valor mínimo + km excedente + tempo excedente proporcional
                $excessKm = $distanceKm - $minDistance;
                $fareCents = $rule->min_fare_cents
                    + (int) round($excessKm * $rule->per_km_cents)
                    + (int) round($durationMinutes * $rule->per_minute_cents);
            }

            $fareCents = max($fareCents, $rule->min_fare_cents);

            // Aplica desconto do cupom
            if ($discountPercent > 0) {
                $fareCents -= (int) round(($fareCents * $discountPercent) / 100);
            } elseif ($fixedDiscountCents > 0) {
                $fareCents = max($rule->min_fare_cents, $fareCents - $fixedDiscountCents);
            }

            return [
                'category' => $rule->category,
                'name' => $rule->name ?? ('SM68 ' . ucfirst($rule->category)),
                'description' => $rule->description ?? '',
                'icon_type' => $rule->icon_type ?? 'electric',
                'propulsion_type' => $rule->propulsion_type ?? 'electric',
                'requires_female_driver' => (bool) $rule->requires_female_driver,
                'fare_cents' => $fareCents,
                'fare_formatted' => 'R$ ' . number_format($fareCents / 100, 2, ',', '.'),
                'eta_minutes' => rand(2, 5),
            ];
        });

        return [
            'distance_km' => round($distanceKm, 2),
            'duration_minutes' => $durationMinutes,
            'categories' => $categories->values(),
        ];
    }

    public function requestRide(User $passenger, array $data): Ride
    {
        // Verifica se o passageiro já tem corrida em andamento
        $activeRide = Ride::where('passenger_id', $passenger->id)
            ->whereIn('status', ['requested', 'searching', 'accepted', 'arrived', 'in_progress'])
            ->first();

        if ($activeRide) {
            throw ValidationException::withMessages([
                'ride' => ['Você já possui uma corrida em andamento (# ' . $activeRide->id . ').'],
            ]);
        }

        $rule = PricingRule::where('category', $data['category'])->where('is_active', true)->first();
        $baseFareCents = $rule ? $rule->base_fare_cents : 500;
        $perKmCents = $rule ? $rule->per_km_cents : 220;
        $perMinuteCents = $rule ? $rule->per_minute_cents : 30;
        $minFareCents = $rule ? $rule->min_fare_cents : 1000;
        $minDistanceKm = $rule ? (float) ($rule->min_distance_km ?? 3.0) : 3.0;
        $feePercent = $rule ? $rule->platform_fee_percent : 15.00;

        $distanceMeters = (int) ($data['distance_meters'] ?? 4000);
        $durationSeconds = (int) ($data['estimated_duration_seconds'] ?? 600);
        $distanceKm = $distanceMeters / 1000;
        $durationMinutes = $durationSeconds / 60;

        if (isset($data['fare_cents'])) {
            $fareCents = (int) $data['fare_cents'];
        } else {
            if ($distanceKm <= $minDistanceKm) {
                $fareCents = $minFareCents;
            } else {
                $excessKm = $distanceKm - $minDistanceKm;
                $fareCents = $minFareCents + (int) round($excessKm * $perKmCents) + (int) round($durationMinutes * $perMinuteCents);
            }
            $fareCents = max($fareCents, $minFareCents);
        }

        $platformFeeCents = (int) round(($fareCents * $feePercent) / 100);
        $driverEarningsCents = $fareCents - $platformFeeCents;

        return Ride::create([
            'passenger_id' => $passenger->id,
            'driver_id' => null,
            'category' => $data['category'],
            'origin_address' => $data['origin_address'],
            'origin_lat' => (float) $data['origin_lat'],
            'origin_lng' => (float) $data['origin_lng'],
            'destination_address' => $data['destination_address'],
            'destination_lat' => (float) $data['destination_lat'],
            'destination_lng' => (float) $data['destination_lng'],
            'distance_meters' => $distanceMeters,
            'estimated_duration_seconds' => $durationSeconds,
            'fare_cents' => $fareCents,
            'driver_earnings_cents' => $driverEarningsCents,
            'platform_fee_cents' => $platformFeeCents,
            'payment_method' => $data['payment_method'] ?? 'pix',
            'payment_status' => 'pending',
            'status' => 'searching',
            'requested_at' => now(),
        ]);
    }

    private function calculateHaversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadiusKm * $c;
    }
}
