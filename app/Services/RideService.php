<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Ride;
use Illuminate\Support\Collection;

class RideService
{
    public function listRides(?string $status = null, ?string $category = null): Collection
    {
        $query = Ride::with(['passenger', 'driver.user']);

        if (!empty($status) && $status !== 'all') {
            $query->where('status', $status);
        }

        if (!empty($category) && $category !== 'all') {
            $query->where('category', $category);
        }

        return $query->latest()->get()->map(function (Ride $ride) {
            return [
                'id' => $ride->id,
                'passenger' => $ride->passenger?->name ?? 'Passageiro',
                'passenger_phone' => $ride->passenger?->phone ?? '-',
                'driver' => $ride->driver?->user?->name ?? 'Aguardando Motorista',
                'driver_phone' => $ride->driver?->user?->phone ?? '-',
                'vehicle' => $ride->driver ? "{$ride->driver->vehicle_model} ({$ride->driver->vehicle_plate})" : '-',
                'category' => strtoupper($ride->category),
                'origin' => $ride->origin_address,
                'destination' => $ride->destination_address,
                'distance_km' => number_format($ride->distance_meters / 1000, 1, ',', '.') . ' km',
                'fare_formatted' => 'R$ ' . number_format($ride->fare_cents / 100, 2, ',', '.'),
                'driver_earnings' => 'R$ ' . number_format($ride->driver_earnings_cents / 100, 2, ',', '.'),
                'platform_fee' => 'R$ ' . number_format($ride->platform_fee_cents / 100, 2, ',', '.'),
                'status' => $ride->status,
                'payment_method' => strtoupper($ride->payment_method),
            ];
        });
    }

    public function cancel(int $rideId, ?string $reason = null): Ride
    {
        $ride = Ride::findOrFail($rideId);
        $ride->status = 'cancelled';
        $ride->cancelled_by = 'system';
        $ride->cancellation_reason = $reason ?? 'Cancelado pela Central';
        $ride->save();

        return $ride;
    }
}
