<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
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
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
            'fcm_token' => 'nullable|string',
        ], [
            'email.required' => 'Informe seu e-mail.',
            'password.required' => 'Informe uma senha.',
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
        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $request->validate([
            'name' => 'required|string|min:3|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|unique:users,phone',
            'password' => 'required|string|min:6',
        ], [
            'name.required' => 'Informe seu nome completo.',
            'name.min' => 'O nome deve ter pelo menos 3 caracteres.',
            'name.max' => 'O nome pode ter no máximo 120 caracteres.',
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'phone.unique' => 'Este telefone/WhatsApp já está cadastrado.',
            'password.required' => 'Informe uma senha.',
            'password.min' => 'A senha deve ter no mínimo 6 caracteres.',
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
        $requireDocs = AppSetting::getBool('require_driver_docs_approval', false);

        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
            'cnh_number' => $request->filled('cnh_number') ? trim((string) $request->input('cnh_number')) : null,
            'vehicle_model' => trim((string) $request->input('vehicle_model', '')),
            'vehicle_plate' => strtoupper(trim((string) $request->input('vehicle_plate', ''))),
        ]);

        $request->validate([
            'name' => 'required|string|min:3|max:120',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|unique:users,phone',
            'password' => 'required|string|min:6',
            'cnh_number' => ($requireDocs ? 'required' : 'nullable') . '|string|unique:drivers,cnh_number',
            'vehicle_model' => 'required|string|max:80',
            'vehicle_plate' => 'required|string|max:15|unique:drivers,vehicle_plate',
            'vehicle_color' => 'nullable|string|max:30',
            'vehicle_year' => 'nullable|integer',
            'gender' => 'nullable|in:male,female',
            'propulsion_type' => 'nullable|in:electric,hybrid,combustion',
            'category' => 'nullable|in:eco_eletrico,eco_hibrido,eco_black,eco_mulher,pop,comfort,moto',
        ], [
            'name.required' => 'Informe seu nome completo.',
            'name.min' => 'O nome deve ter pelo menos 3 caracteres.',
            'name.max' => 'O nome pode ter no máximo 120 caracteres.',
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'phone.unique' => 'Este telefone/WhatsApp já está cadastrado.',
            'password.required' => 'Informe uma senha.',
            'password.min' => 'A senha deve ter no mínimo 6 caracteres.',
            'cnh_number.required' => 'Informe o número da CNH.',
            'cnh_number.unique' => 'Esta CNH já está cadastrada.',
            'vehicle_model.required' => 'Informe o modelo do veículo.',
            'vehicle_model.max' => 'O modelo do veículo pode ter no máximo 80 caracteres.',
            'vehicle_plate.required' => 'Informe a placa do veículo.',
            'vehicle_plate.max' => 'A placa do veículo pode ter no máximo 15 caracteres.',
            'vehicle_plate.unique' => 'Esta placa já está cadastrada.',
            'vehicle_year.integer' => 'Informe um ano válido para o veículo.',
            'gender.in' => 'Gênero inválido.',
            'propulsion_type.in' => 'Tipo de propulsão inválido.',
            'category.in' => 'Categoria de veículo inválida.',
        ]);

        $cnhPath = $request->hasFile('cnh_photo') 
            ? $request->file('cnh_photo')->store('documents/cnh', 'public') 
            : null;

        $crlvPath = $request->hasFile('crlv_photo') 
            ? $request->file('crlv_photo')->store('documents/crlv', 'public') 
            : null;

        $result = $this->authService->registerDriver($request->all(), $cnhPath, $crlvPath);

        $message = $requireDocs
            ? 'Motorista cadastrado! Aguarde a aprovação dos documentos pela administração.'
            : 'Motorista cadastrado e aprovado automaticamente!';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $result,
        ], 201);
    }

    public function registrationConfig(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'require_driver_docs_approval' => AppSetting::getBool('require_driver_docs_approval', false),
            ],
        ]);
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
