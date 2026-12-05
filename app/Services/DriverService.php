<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Driver;
use Illuminate\Support\Collection;

class DriverService
{
    public function listDrivers(?string $search = null, ?string $status = null): Collection
    {
        $query = Driver::with('user');

        if (!empty($status)) {
            match ($status) {
                'pending' => $query->where('is_approved', false),
                'approved' => $query->where('is_approved', true),
                'online' => $query->where('is_online', true),
                default => null,
            };
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('vehicle_plate', 'like', "%{$search}%")
                  ->orWhere('cnh_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        return $query->latest()->get()->map(function (Driver $driver) {
            return [
                'id' => $driver->id,
                'name' => $driver->user?->name ?? 'Motorista',
                'email' => $driver->user?->email,
                'phone' => $driver->user?->phone ?? 'Sem telefone',
                'user_status' => $driver->user?->status ?? 'active',
                'cnh' => $driver->cnh_number,
                'crlv' => $driver->crlv_number ?? '-',
                'vehicle' => $driver->vehicle_model,
                'plate' => $driver->vehicle_plate,
                'color' => $driver->vehicle_color,
                'year' => $driver->vehicle_year,
                'category' => strtoupper($driver->category),
                'is_approved' => (bool) $driver->is_approved,
                'is_online' => (bool) $driver->is_online,
                'rating' => $driver->rating_avg,
                'total_rides' => $driver->total_rides_count,
                'balance' => 'R$ ' . number_format($driver->wallet_balance_cents / 100, 2, ',', '.'),
            ];
        });
    }

    public function approve(int $driverId): Driver
    {
        $driver = Driver::findOrFail($driverId);
        $driver->is_approved = true;
        $driver->save();

        return $driver;
    }

    public function toggleBlock(int $driverId): array
    {
        $driver = Driver::findOrFail($driverId);
        $user = $driver->user;
        $user->status = ($user->status === 'suspended') ? 'active' : 'suspended';
        $user->save();

        if ($user->status === 'suspended') {
            $driver->is_online = false;
            $driver->save();
        }

        return [
            'status' => $user->status,
            'driver_name' => $user->name,
        ];
    }
}
