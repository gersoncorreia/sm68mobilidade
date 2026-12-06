<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\PassengerRideService;
use App\Models\Ride;
use App\Models\Driver;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class PassengerController extends Controller
{
    public function __construct(
        private readonly PassengerRideService $passengerRideService
    ) {}

    public function estimate(Request $request): JsonResponse
    {
        $request->validate([
            'origin_lat' => 'required|numeric',
            'origin_lng' => 'required|numeric',
            'destination_lat' => 'required|numeric',
            'destination_lng' => 'required|numeric',
            'coupon_code' => 'nullable|string',
            'distance_km' => 'nullable|numeric|min:0.1',
            'duration_minutes' => 'nullable|numeric|min:1',
        ], [
            'origin_lat.required' => 'Localização de partida não identificada.',
            'origin_lat.numeric' => 'Latitude de partida inválida.',
            'origin_lng.required' => 'Localização de partida não identificada.',
            'origin_lng.numeric' => 'Longitude de partida inválida.',
            'destination_lat.required' => 'Localização de destino não identificada.',
            'destination_lat.numeric' => 'Latitude de destino inválida.',
            'destination_lng.required' => 'Localização de destino não identificada.',
            'destination_lng.numeric' => 'Longitude de destino inválida.',
            'distance_km.numeric' => 'A distância informada deve ser numérica.',
            'distance_km.min' => 'A distância mínima da rota deve ser de 0,1 km.',
            'duration_minutes.numeric' => 'A duração informada deve ser numérica.',
            'duration_minutes.min' => 'A duração mínima estimada deve ser de 1 minuto.',
        ]);

        $estimate = $this->passengerRideService->estimateFare(
            (float) $request->origin_lat,
            (float) $request->origin_lng,
            (float) $request->destination_lat,
            (float) $request->destination_lng,
            $request->coupon_code,
            $request->filled('distance_km') ? (float) $request->distance_km : null,
            $request->filled('duration_minutes') ? (float) $request->duration_minutes : null
        );

        return response()->json([
            'success' => true,
            'data' => $estimate,
        ]);
    }

    public function requestRide(Request $request): JsonResponse
    {
        $request->validate([
            'category' => 'required|in:eco_eletrico,eco_hibrido,eco_black,eco_mulher,pop,comfort,moto',
            'origin_address' => 'required|string',
            'origin_lat' => 'required|numeric',
            'origin_lng' => 'required|numeric',
            'destination_address' => 'required|string',
            'destination_lat' => 'required|numeric',
            'destination_lng' => 'required|numeric',
            'payment_method' => 'required|in:pix,credit_card,cash,pos_machine,wallet',
        ], [
            'category.required' => 'Selecione uma categoria de viagem.',
            'category.in' => 'Categoria de viagem inválida.',
            'origin_address.required' => 'Informe o endereço de partida.',
            'origin_lat.required' => 'Localização de partida não identificada.',
            'origin_lat.numeric' => 'Latitude de partida inválida.',
            'origin_lng.required' => 'Localização de partida não identificada.',
            'origin_lng.numeric' => 'Longitude de partida inválida.',
            'destination_address.required' => 'Informe o endereço de destino.',
            'destination_lat.required' => 'Localização de destino não identificada.',
            'destination_lat.numeric' => 'Latitude de destino inválida.',
            'destination_lng.required' => 'Localização de destino não identificada.',
            'destination_lng.numeric' => 'Longitude de destino inválida.',
            'payment_method.required' => 'Selecione a forma de pagamento.',
            'payment_method.in' => 'Forma de pagamento inválida.',
        ]);

        // Resolve o usuário autenticado via Sanctum Bearer Token; só faz fallback se não houver token válido
        $passenger = $this->resolveAuthenticatedUser($request) ?? User::where('role', 'passenger')->first();

        if (!$passenger) {
            abort(401, 'Passageiro não identificado.');
        }

        $ride = $this->passengerRideService->requestRide($passenger, $request->all());

        try {
            event(new \App\Events\RideRequestedEvent($ride));
        } catch (\Throwable $e) {
            // Ignora erro caso o servidor de broadcast não esteja ativo
        }

        return response()->json([
            'success' => true,
            'message' => 'Corrida solicitada com sucesso. Buscando motoristas próximos.',
            'data' => $ride,
        ], 201);
    }

    public function rateRide(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
        ]);

        $authUser = $this->resolveAuthenticatedUser($request);
        $ride = Ride::find($id)
            ?? ($authUser
                ? Ride::where('passenger_id', $authUser->id)->where('status', 'completed')->latest()->first()
                : null)
            ?? Ride::where('status', 'completed')->latest()->first();

        if (!$ride) {
            return response()->json([
                'success' => false,
                'message' => 'Corrida não encontrada para avaliação.',
            ], 404);
        }

        $rating = (int) $request->input('rating');
        if ($ride->driver) {
            $driver = $ride->driver;
            $totalRides = max(1, (int) $driver->total_rides_count);
            $currentAvg = (float) ($driver->rating_avg ?? 5.0);
            $newAvg = round((($currentAvg * ($totalRides - 1)) + $rating) / $totalRides, 2);
            $driver->update(['rating_avg' => min(5.0, max(1.0, $newAvg))]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Avaliação registrada com sucesso! Obrigado por viajar com a SM68.',
            'data' => [
                'ride_id' => $ride->id,
                'rating' => $rating,
                'comment' => $request->input('comment'),
            ],
        ]);
    }

    public function getActiveRide(Request $request): JsonResponse
    {
        $passenger = $this->resolveAuthenticatedUser($request) ?? User::where('role', 'passenger')->first();
        if (!$passenger) {
            return response()->json(['success' => true, 'data' => null]);
        }

        $ride = Ride::with(['driver.user'])
            ->where('passenger_id', $passenger->id)
            ->whereIn('status', ['requested', 'searching', 'accepted', 'arrived', 'in_progress'])
            ->latest()
            ->first();

        return response()->json([
            'success' => true,
            'data' => $ride,
        ]);
    }

    public function showRide(Request $request, int $id): JsonResponse
    {
        $this->resolveAuthenticatedUser($request);

        $ride = Ride::with(['driver.user', 'passenger'])->find($id);

        if (!$ride) {
            return response()->json([
                'success' => false,
                'message' => 'Corrida não encontrada.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $ride,
        ]);
    }

    public function cancelRide(Request $request, int $id): JsonResponse
    {
        $authUser = $this->resolveAuthenticatedUser($request);
        $ride = Ride::find($id);
        if (!$ride) {
            $passenger = $authUser ?? User::where('role', 'passenger')->first();
            $ride = $passenger
                ? Ride::where('passenger_id', $passenger->id)
                    ->whereIn('status', ['requested', 'searching', 'accepted', 'arrived'])
                    ->latest()
                    ->first()
                : null;
        }

        if (!$ride) {
            return response()->json(['success' => false, 'message' => 'Corrida não encontrada para cancelamento.'], 404);
        }

        $ride->update([
            'status' => 'cancelled',
            'cancelled_by' => ($authUser && (int) $authUser->id === (int) $ride->passenger_id) ? 'passenger' : 'driver',
            'cancellation_reason' => $request->input('reason', 'Cancelado pelo aplicativo'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Corrida cancelada com sucesso.',
            'data' => $ride,
        ]);
    }

    public function getRideMessages(Request $request, int $id): JsonResponse
    {
        $this->resolveAuthenticatedUser($request);
        $ride = Ride::find($id);

        $messages = \App\Models\RideMessage::with('sender:id,name,role')
            ->where('ride_id', $id)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($msg) => [
                'id' => $msg->id,
                'ride_id' => $msg->ride_id,
                'sender_id' => $msg->sender_id,
                'sender_name' => $msg->sender?->name ?? 'Usuário',
                'is_from_passenger' => $ride
                    ? ((int) $msg->sender_id === (int) $ride->passenger_id)
                    : (($msg->sender?->role ?? 'passenger') === 'passenger'),
                'message' => $msg->message,
                'created_at' => $msg->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => $messages,
        ]);
    }

    public function sendRideMessage(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:500',
        ]);

        $sender = $this->resolveAuthenticatedUser($request) ?? User::where('role', 'passenger')->first();
        if (!$sender) {
            abort(401, 'Usuário não identificado.');
        }

        $ride = Ride::find($id);

        $msg = \App\Models\RideMessage::create([
            'ride_id' => $id,
            'sender_id' => $sender->id,
            'message' => $request->input('message'),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $msg->id,
                'ride_id' => $msg->ride_id,
                'sender_id' => $msg->sender_id,
                'sender_name' => $sender->name,
                'is_from_passenger' => $ride
                    ? ((int) $sender->id === (int) $ride->passenger_id)
                    : ($sender->role === 'passenger'),
                'message' => $msg->message,
                'created_at' => $msg->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function nearbyDrivers(Request $request): JsonResponse
    {
        $drivers = Driver::with('user:id,name')
            ->where('is_online', true)
            ->where('is_approved', true)
            ->get(['id', 'user_id', 'vehicle_model', 'category', 'current_lat', 'current_lng', 'rating_avg']);

        return response()->json([
            'success' => true,
            'data' => $drivers,
        ]);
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
