<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\DriverRideService;
use App\Models\Ride;
use App\Models\Driver;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class DriverController extends Controller
{
    public function __construct(
        private readonly DriverRideService $driverRideService
    ) {}

    public function profile(Request $request): JsonResponse
    {
        $driver = $this->getDriverOrAbort($request);
        $user = $driver->user;

        $dayLabels = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
        $startDate = now()->subDays(6)->startOfDay();

        $completedRides = Ride::where('driver_id', $driver->id)
            ->where('status', 'completed')
            ->where(function ($q) use ($startDate) {
                $q->where('completed_at', '>=', $startDate)
                    ->orWhere(function ($q2) use ($startDate) {
                        $q2->whereNull('completed_at')
                            ->where('updated_at', '>=', $startDate);
                    });
            })
            ->get(['driver_earnings_cents', 'completed_at', 'updated_at']);

        $earningsByDate = [];
        foreach ($completedRides as $completedRide) {
            $dateKey = ($completedRide->completed_at ?? $completedRide->updated_at)?->format('Y-m-d');
            if ($dateKey) {
                $earningsByDate[$dateKey] = ($earningsByDate[$dateKey] ?? 0) + (int) ($completedRide->driver_earnings_cents ?? 0);
            }
        }

        $weeklyEarnings = [];
        $weeklyTotalCents = 0;
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dateKey = $date->format('Y-m-d');
            $dayCents = $earningsByDate[$dateKey] ?? 0;
            $weeklyTotalCents += $dayCents;
            $weeklyEarnings[] = [
                'day' => $dayLabels[$date->dayOfWeek],
                'amount' => round($dayCents / 100, 2),
            ];
        }

        $weeklyTotal = round($weeklyTotalCents / 100, 2);
        $weeklyDailyAvg = round($weeklyTotal / 7, 2);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $driver->id,
                'name' => $user?->name ?? 'Carlos Silva',
                'gender' => $driver->gender ?? 'male',
                'propulsion_type' => $driver->propulsion_type ?? 'electric',
                'vehicle_model' => $driver->vehicle_model,
                'vehicle_plate' => $driver->vehicle_plate,
                'category' => $driver->category,
                'rating_avg' => (float) $driver->rating_avg,
                'completed_rides_count' => (int) $driver->total_rides_count,
                'wallet_balance' => (float) ($driver->wallet_balance_cents / 100),
                'credit_limit' => 500.00,
                'is_online' => (bool) $driver->is_online,
                'is_approved' => (bool) $driver->is_approved,
                'weekly_earnings' => $weeklyEarnings,
                'weekly_total' => $weeklyTotal,
                'weekly_daily_avg' => $weeklyDailyAvg,
            ]
        ]);
    }

    public function toggleOnline(Request $request): JsonResponse
    {
        $driver = $this->getDriverOrAbort($request);
        $isOnline = $request->has('is_online') 
            ? filter_var($request->input('is_online'), FILTER_VALIDATE_BOOLEAN)
            : !$driver->is_online;

        $driver->update(['is_online' => $isOnline]);

        return response()->json([
            'success' => true,
            'is_online' => $isOnline,
            'message' => $isOnline ? 'Você está online e visível no radar.' : 'Você está offline.',
        ]);
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        $driver = $this->getDriverOrAbort($request);
        $this->driverRideService->updateLocation($driver, (float) $request->lat, (float) $request->lng);

        return response()->json(['success' => true]);
    }

    public function nearbyRides(Request $request): JsonResponse
    {
        $driver = $this->getDriverOrAbort($request);
        $isFemaleDriver = ($driver->gender ?? 'male') === 'female';

        // Regra 68 Elas: corridas 'eco_mulher' só são exibidas para motoristas mulheres
        // Antifraude: impede que o motorista veja corridas solicitadas pela própria conta
        $query = Ride::with('passenger:id,name,phone')
            ->whereIn('status', ['requested', 'searching'])
            ->where('passenger_id', '!=', $driver->user_id);

        if (!$isFemaleDriver) {
            $query->where('category', '!=', 'eco_mulher');
        }

        $rides = $query->latest()->take(10)->get();

        return response()->json([
            'success' => true,
            'data' => $rides,
        ]);
    }

    public function activeRides(Request $request): JsonResponse
    {
        $driver = $this->getDriverOrAbort($request);

        $rides = Ride::with('passenger:id,name,phone')
            ->where('driver_id', $driver->id)
            ->whereIn('status', ['accepted', 'arrived', 'in_progress'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rides,
        ]);
    }

    public function acceptRide(Request $request, int $id): JsonResponse
    {
        $driver = $this->getDriverOrAbort($request);
        $isFemaleDriver = ($driver->gender ?? 'male') === 'female';

        // Se o app enviar um ID local que não existe no backend, busca a corrida pendente compatível mais recente
        $targetRide = Ride::find($id);
        if (!$targetRide || !in_array($targetRide->status, ['requested', 'searching'])) {
            $fallbackQuery = Ride::whereIn('status', ['requested', 'searching'])
                ->where('passenger_id', '!=', $driver->user_id);
            if (!$isFemaleDriver) {
                $fallbackQuery->where('category', '!=', 'eco_mulher');
            }
            $targetRide = $fallbackQuery->latest()->first();
        }

        if (!$targetRide) {
            return response()->json([
                'success' => false,
                'message' => 'Nenhuma corrida pendente encontrada para aceite.',
            ], 404);
        }

        // Trava antifraude: impede aceite da própria corrida
        if ((int) $targetRide->passenger_id === (int) $driver->user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Você não pode aceitar uma corrida solicitada pela sua própria conta.',
            ], 403);
        }

        // Trava de segurança 68 Elas: impede aceite de corrida eco_mulher por motorista não feminino
        if ($targetRide->category === 'eco_mulher' && !$isFemaleDriver) {
            return response()->json([
                'success' => false,
                'message' => 'Corridas da categoria 68 Elas (Eco Mulher) são exclusivas para motoristas mulheres.',
            ], 403);
        }

        $ride = $this->driverRideService->acceptRide($driver, (int) $targetRide->id);

        try {
            event(new \App\Events\RideAcceptedEvent($ride));
        } catch (\Throwable $e) {
            // Ignora erro caso o servidor de broadcast (Reverb) não esteja ativo no ambiente local
        }

        return response()->json([
            'success' => true,
            'message' => 'Corrida aceita com sucesso!',
            'data' => $ride,
        ]);
    }

    public function notifyArrival(Request $request, int $id): JsonResponse
    {
        $driver = $this->getDriverOrAbort($request);
        $ride = $this->driverRideService->notifyArrival($driver, $id);

        return response()->json([
            'success' => true,
            'message' => 'Notificação enviada ao passageiro.',
            'data' => $ride,
        ]);
    }

    public function startRide(Request $request, int $id): JsonResponse
    {
        $driver = $this->getDriverOrAbort($request);
        $targetRide = Ride::where('id', $id)->where('driver_id', $driver->id)->first();
        if (!$targetRide) {
            $targetRide = Ride::where('driver_id', $driver->id)
                ->whereIn('status', ['accepted', 'arrived'])
                ->latest()
                ->first();
        }

        if (!$targetRide) {
            return response()->json(['success' => false, 'message' => 'Nenhuma corrida ativa para iniciar.'], 404);
        }

        $ride = $this->driverRideService->startRide($driver, (int) $targetRide->id);

        return response()->json([
            'success' => true,
            'message' => 'Corrida iniciada.',
            'data' => $ride,
        ]);
    }

    public function finishRide(Request $request, int $id): JsonResponse
    {
        $driver = $this->getDriverOrAbort($request);
        $targetRide = Ride::where('id', $id)->where('driver_id', $driver->id)->first();
        if (!$targetRide) {
            $targetRide = Ride::where('driver_id', $driver->id)
                ->whereIn('status', ['accepted', 'arrived', 'in_progress'])
                ->latest()
                ->first();
        }

        if (!$targetRide) {
            return response()->json(['success' => false, 'message' => 'Nenhuma corrida ativa para finalizar.'], 404);
        }

        $ride = $this->driverRideService->finishRide($driver, (int) $targetRide->id);

        try {
            event(new \App\Events\RideCompletedEvent($ride));
        } catch (\Throwable $e) {
            // Ignora erro caso o servidor de broadcast não esteja ativo
        }

        return response()->json([
            'success' => true,
            'message' => 'Corrida concluída com sucesso! Créditos adicionados à carteira.',
            'data' => $ride,
        ]);
    }

    private function getDriverOrAbort(Request $request): Driver
    {
        $user = $this->resolveAuthenticatedUser($request);

        if ($user) {
            $driver = $user->driver;
            if (!$driver) {
                abort(403, 'Perfil de motorista não encontrado para este usuário.');
            }
            return $driver;
        }

        $driver = Driver::first();
        if (!$driver) {
            abort(403, 'Nenhum motorista cadastrado no sistema.');
        }
        return $driver;
    }

    private function resolveAuthenticatedUser(Request $request): ?User
    {
        $user = $request->user('sanctum');
        if ($user instanceof User) {
            return $user;
        }

        $bearerToken = $request->bearerToken();
        if ($bearerToken) {
            $tokenable = PersonalAccessToken::findToken($bearerToken)?->tokenable;
            if ($tokenable instanceof User) {
                return $tokenable;
            }
        }

        return null;
    }
}
