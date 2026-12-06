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
        ?string $couponCode = null,
        ?float $routeDistanceKm = null,
        ?float $routeDurationMin = null
    ): array {
        // Distância real por ruas (OSRM) quando fornecida; caso contrário, Haversine com fator urbano 1.30
        if ($routeDistanceKm !== null && $routeDistanceKm > 0.05) {
            $distanceKm = $routeDistanceKm;
        } else {
            $distanceKm = $this->calculateHaversineDistance($originLat, $originLng, $destinationLat, $destinationLng) * 1.30;
        }

        // Duração real da rota ou estimativa urbana média (28 km/h)
        if ($routeDurationMin !== null && $routeDurationMin > 0) {
            $durationMinutes = max(1, (int) round($routeDurationMin));
        } else {
            $durationMinutes = max(3, (int) round(($distanceKm / 28) * 60));
        }

        // Busca regras ativas
        $rules = PricingRule::where('is_active', true)->get();

        // Busca motoristas online e aprovados para cálculo real de ETA por categoria
        $onlineDrivers = Driver::where('is_online', true)
            ->where('is_approved', true)
            ->whereNotNull('current_lat')
            ->whereNotNull('current_lng')
            ->get(['id', 'category', 'gender', 'current_lat', 'current_lng']);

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

        $categories = $rules->map(function ($rule) use ($originLat, $originLng, $distanceKm, $durationMinutes, $discountPercent, $fixedDiscountCents, $onlineDrivers) {
            $minDistance = (float) ($rule->min_distance_km ?? 3.0);

            // Regra unificada: até a distância mínima cobra preço fixo mínimo; acima, soma km e minutos excedentes
            if ($distanceKm <= $minDistance) {
                $fareCents = $rule->min_fare_cents;
            } else {
                $excessKm = $distanceKm - $minDistance;
                $excessMin = max(0.0, $durationMinutes - (($minDistance / 28) * 60));
                $fareCents = $rule->min_fare_cents
                    + (int) round($excessKm * $rule->per_km_cents)
                    + (int) round($excessMin * $rule->per_minute_cents);
            }

            $fareCents = max($fareCents, $rule->min_fare_cents);

            // Aplica desconto do cupom
            if ($discountPercent > 0) {
                $fareCents -= (int) round(($fareCents * $discountPercent) / 100);
            } elseif ($fixedDiscountCents > 0) {
                $fareCents = max($rule->min_fare_cents, $fareCents - $fixedDiscountCents);
            }

            // Calcula ETA baseado no motorista online mais próximo da categoria (ou 4 min padrão)
            $etaMinutes = $this->calculateCategoryEtaMinutes($onlineDrivers, $rule, $originLat, $originLng);

            return [
                'category' => $rule->category,
                'name' => $rule->name ?? ('SM68 ' . ucfirst($rule->category)),
                'description' => $rule->description ?? '',
                'icon_type' => $rule->icon_type ?? 'electric',
                'propulsion_type' => $rule->propulsion_type ?? 'electric',
                'requires_female_driver' => (bool) $rule->requires_female_driver,
                'fare_cents' => $fareCents,
                'fare_formatted' => 'R$ ' . number_format($fareCents / 100, 2, ',', '.'),
                'eta_minutes' => $etaMinutes,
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
                $excessMin = max(0.0, $durationMinutes - (($minDistanceKm / 28) * 60));
                $fareCents = $minFareCents
                    + (int) round($excessKm * $perKmCents)
                    + (int) round($excessMin * $perMinuteCents);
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

    private function calculateCategoryEtaMinutes(
        \Illuminate\Support\Collection $onlineDrivers,
        PricingRule $rule,
        float $originLat,
        float $originLng
    ): int {
        $matchingDrivers = $onlineDrivers->filter(function ($driver) use ($rule) {
            if ($driver->category !== $rule->category) {
                return false;
            }
            if ($rule->requires_female_driver && $driver->gender !== 'female') {
                return false;
            }
            return true;
        });

        if ($matchingDrivers->isEmpty()) {
            return 4;
        }

        $minDistanceKm = null;
        foreach ($matchingDrivers as $driver) {
            $dist = $this->calculateHaversineDistance(
                $originLat,
                $originLng,
                (float) $driver->current_lat,
                (float) $driver->current_lng
            ) * 1.30;

            if ($minDistanceKm === null || $dist < $minDistanceKm) {
                $minDistanceKm = $dist;
            }
        }

        if ($minDistanceKm === null) {
            return 4;
        }

        return max(2, min(25, (int) round(($minDistanceKm / 28) * 60)));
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
