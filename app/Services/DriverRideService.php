<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Driver;
use App\Models\Ride;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class DriverRideService
{
    /**
     * Atualiza telemetria GPS e status online
     */
    public function updateLocation(Driver $driver, float $lat, float $lng): void
    {
        $driver->update([
            'current_lat' => $lat,
            'current_lng' => $lng,
            'is_online' => true,
        ]);
    }

    /**
     * Aceite seguro com Lock Atômico anti-concorrência
     */
    public function acceptRide(Driver $driver, int $rideId): Ride
    {
        if (!$driver->is_approved) {
            throw ValidationException::withMessages([
                'driver' => ['Seu cadastro ainda está em análise pela administração.'],
            ]);
        }

        // Lock atômico de 5 segundos para garantir que apenas 1 motorista capture a chamada
        $lock = Cache::lock("ride:accept:{$rideId}", 5);

        if (!$lock->get()) {
            throw ValidationException::withMessages([
                'ride' => ['Esta corrida acabou de ser aceita por outro motorista.'],
            ]);
        }

        try {
            $ride = Ride::findOrFail($rideId);

            if (!in_array($ride->status, ['requested', 'searching'])) {
                throw ValidationException::withMessages([
                    'ride' => ['Esta corrida não está mais disponível para aceite.'],
                ]);
            }

            $ride->update([
                'driver_id' => $driver->id,
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            return $ride;
        } finally {
            $lock->release();
        }
    }

    public function notifyArrival(Driver $driver, int $rideId): Ride
    {
        $ride = Ride::where('id', $rideId)->where('driver_id', $driver->id)->firstOrFail();
        $ride->update(['status' => 'arrived']);
        return $ride;
    }

    public function startRide(Driver $driver, int $rideId): Ride
    {
        $ride = Ride::where('id', $rideId)->where('driver_id', $driver->id)->firstOrFail();
        $ride->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
        return $ride;
    }

    public function finishRide(Driver $driver, int $rideId): Ride
    {
        $ride = Ride::where('id', $rideId)->where('driver_id', $driver->id)->firstOrFail();

        $paymentStatus = ($ride->payment_method === 'pix' && $ride->payment_status !== 'paid')
            ? 'pending'
            : 'paid';

        $ride->update([
            'status' => 'completed',
            'payment_status' => $paymentStatus,
            'completed_at' => now(),
        ]);

        // Credita os ganhos líquidos na carteira do motorista
        $driver->increment('wallet_balance_cents', $ride->driver_earnings_cents);
        $driver->increment('total_rides_count', 1);

        // Registra transação financeira
        WalletTransaction::create([
            'driver_id' => $driver->id,
            'ride_id' => $ride->id,
            'type' => 'ride_earning',
            'amount_cents' => $ride->driver_earnings_cents,
            'description' => "Repasse da Corrida #{$ride->id}",
        ]);

        return $ride;
    }
}
