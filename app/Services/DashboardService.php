<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Models\Driver;
use App\Models\Ride;
use App\Models\PricingRule;

class DashboardService
{
    public function getStats(): array
    {
        $today = now()->startOfDay();

        $todayRevenueCents = (int) Ride::where('status', 'completed')
            ->where('completed_at', '>=', $today)
            ->sum('fare_cents');

        $todayPlatformFeesCents = (int) Ride::where('status', 'completed')
            ->where('completed_at', '>=', $today)
            ->sum('platform_fee_cents');

        $activeRidesCount = Ride::whereIn('status', ['requested', 'searching', 'accepted', 'arrived', 'in_progress'])->count();
        $onlineDriversCount = Driver::where('is_online', true)->count();
        $totalDriversCount = Driver::count();
        $pendingDriversCount = Driver::where('is_approved', false)->count();
        $totalPassengersCount = User::where('role', 'passenger')->count();

        return [
            'kpis' => [
                'today_revenue' => 'R$ ' . number_format($todayRevenueCents / 100, 2, ',', '.'),
                'platform_earnings' => 'R$ ' . number_format($todayPlatformFeesCents / 100, 2, ',', '.'),
                'active_rides' => $activeRidesCount,
                'online_drivers' => $onlineDriversCount,
                'total_drivers' => $totalDriversCount,
                'pending_drivers' => $pendingDriversCount,
                'total_passengers' => $totalPassengersCount,
            ],
            'recent_rides' => $this->getRecentRides(),
            'drivers' => $this->getOnlineDrivers(),
            'pricing' => PricingRule::where('is_active', true)->get(),
        ];
    }

    private function getRecentRides(): array
    {
        return Ride::with(['passenger:id,name,phone', 'driver.user:id,name'])
            ->latest()
            ->take(6)
            ->get()
            ->map(function ($ride) {
                return [
                    'id' => $ride->id,
                    'passenger' => $ride->passenger?->name ?? 'Passageiro',
                    'driver' => $ride->driver?->user?->name ?? 'Aguardando',
                    'category' => strtoupper($ride->category),
                    'origin' => $ride->origin_address,
                    'destination' => $ride->destination_address,
                    'fare_formatted' => 'R$ ' . number_format($ride->fare_cents / 100, 2, ',', '.'),
                    'status' => $ride->status,
                    'payment_method' => strtoupper($ride->payment_method),
                ];
            })->toArray();
    }

    private function getOnlineDrivers(): array
    {
        return Driver::with('user:id,name,phone')
            ->where('is_online', true)
            ->get()
            ->map(function ($driver) {
                return [
                    'id' => $driver->id,
                    'name' => $driver->user?->name ?? 'Motorista',
                    'vehicle' => $driver->vehicle_model,
                    'plate' => $driver->vehicle_plate,
                    'rating' => $driver->rating_avg,
                    'category' => strtoupper($driver->category),
                ];
            })->toArray();
    }
}
