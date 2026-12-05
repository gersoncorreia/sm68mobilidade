<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\AuthService;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
            'fcm_token' => 'nullable|string',
        ]);

        $result = $this->authService->login(
            $request->input('email'),
            $request->input('password'),
            $request->input('fcm_token')
        );

        return response()->json([
            'success' => true,
            'message' => 'Login realizado com sucesso.',
            'data' => $result,
        ]);
    }

    public function registerPassenger(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|unique:users,phone',
            'password' => 'required|string|min:6',
        ]);

        $result = $this->authService->registerPassenger($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Passageiro cadastrado com sucesso.',
            'data' => $result,
        ], 201);
    }

    public function registerDriver(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|unique:users,phone',
            'password' => 'required|string|min:6',
            'cnh_number' => 'nullable|string|unique:drivers,cnh_number',
            'vehicle_model' => 'required|string|max:80',
            'vehicle_plate' => 'required|string|max:15|unique:drivers,vehicle_plate',
            'vehicle_color' => 'nullable|string|max:30',
            'vehicle_year' => 'nullable|integer',
            'gender' => 'nullable|in:male,female',
            'propulsion_type' => 'nullable|in:electric,hybrid,combustion',
            'category' => 'nullable|in:eco_eletrico,eco_hibrido,eco_black,eco_mulher,pop,comfort,moto',
        ]);

        $cnhPath = $request->hasFile('cnh_photo') 
            ? $request->file('cnh_photo')->store('documents/cnh', 'public') 
            : null;

        $crlvPath = $request->hasFile('crlv_photo') 
            ? $request->file('crlv_photo')->store('documents/crlv', 'public') 
            : null;

        $result = $this->authService->registerDriver($request->all(), $cnhPath, $crlvPath);

        return response()->json([
            'success' => true,
            'message' => 'Motorista cadastrado com sucesso. Documentação enviada para análise.',
            'data' => $result,
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->authService->formatUser($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sessão encerrada com sucesso.',
        ]);
    }
}
