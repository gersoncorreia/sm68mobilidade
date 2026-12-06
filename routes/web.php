<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDashboardController;

// Página Inicial / Landing Page Oficial SM68 Mobilidade
Route::get('/', function () {
    return view('landing');
})->name('landing');

// Autenticação Administrativa
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// Painel Administrativo e APIs protegidas
Route::middleware('admin.auth')->group(function () {
    // Painel Administrativo Customizado Vue 3 + Tailwind v4
    Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    // Endpoints da API Administrativa e Métricas
    Route::prefix('admin/api')->group(function () {
        Route::get('/stats', [AdminDashboardController::class, 'stats']);

        // Motoristas
        Route::get('/drivers', [AdminDashboardController::class, 'getDrivers']);
        Route::post('/drivers/{id}/approve', [AdminDashboardController::class, 'approveDriver']);
        Route::post('/drivers/{id}/toggle-block', [AdminDashboardController::class, 'toggleDriverBlock']);

        // Corridas / Despacho
        Route::get('/rides', [AdminDashboardController::class, 'getRides']);
        Route::post('/rides/{id}/cancel', [AdminDashboardController::class, 'cancelRide']);

        // Tarifas e Categorias de Viagem
        Route::get('/pricing', [AdminDashboardController::class, 'getPricing']);
        Route::post('/pricing', [AdminDashboardController::class, 'createPricing']);
        Route::post('/pricing/{id}', [AdminDashboardController::class, 'updatePricing']);
        Route::post('/pricing/{id}/toggle', [AdminDashboardController::class, 'togglePricing']);

        // Cupons
        Route::get('/coupons', [AdminDashboardController::class, 'getCoupons']);
        Route::post('/coupons', [AdminDashboardController::class, 'createCoupon']);
        Route::post('/coupons/{id}/toggle', [AdminDashboardController::class, 'toggleCoupon']);

        // Anúncios Locais
        Route::get('/ads', [AdminDashboardController::class, 'getAds']);
        Route::post('/ads', [AdminDashboardController::class, 'createAd']);
        Route::post('/ads/{id}/toggle', [AdminDashboardController::class, 'toggleAd']);

        // Financeiro
        Route::get('/financial', [AdminDashboardController::class, 'getFinancial']);

        // Configurações do Aplicativo
        Route::get('/settings', [AdminDashboardController::class, 'getSettings']);
        Route::post('/settings/toggle-driver-docs', [AdminDashboardController::class, 'toggleDriverDocs']);
    });
});

// Endpoint público para simulação rápida de corrida na Landing Page
Route::post('/api/landing/estimate', function (\Illuminate\Http\Request $request) {
    $origin = $request->input('origin', 'Centro, Rio Branco - AC');
    $destination = $request->input('destination', 'Via Verde Shopping');
    $distanceKm = max(2.5, round(strlen($origin . $destination) % 15 + 3.2, 1));
    $durationMin = (int) round($distanceKm * 2.4);

    $categories = [
        [
            'id' => 'eco_eletrico',
            'name' => 'Eco Elétrico ⚡',
            'badge' => '100% BEV',
            'desc' => 'Carro 100% elétrico, emissão zero, conforto total e silêncio a bordo.',
            'base_price' => 7.00,
            'per_km' => 2.20,
            'price' => round(7.00 + ($distanceKm * 2.20), 2),
            'eta' => '3 min',
            'color' => '#10B981'
        ],
        [
            'id' => '68_elas',
            'name' => '68 Elas 👩‍🦰',
            'badge' => 'Exclusivo Mulheres',
            'desc' => 'Segurança e tranquilidade de mulher para mulher, com motoristas dedicadas.',
            'base_price' => 6.50,
            'per_km' => 2.10,
            'price' => round(6.50 + ($distanceKm * 2.10), 2),
            'eta' => '4 min',
            'color' => '#EC4899'
        ],
        [
            'id' => 'eco_hibrido',
            'name' => 'Eco Híbrido 🌿',
            'badge' => 'Híbrido HEV',
            'desc' => 'Economia sustentável e alta eficiência para viagens urbanas e trajetos longos.',
            'base_price' => 6.00,
            'per_km' => 1.95,
            'price' => round(6.00 + ($distanceKm * 1.95), 2),
            'eta' => '5 min',
            'color' => '#EAB308'
        ],
        [
            'id' => 'eco_black',
            'name' => 'Eco Black ⭐',
            'badge' => 'Premium Executivo',
            'desc' => 'Sedans e SUVs elétricos de alto padrão com motoristas VIPs qualificados.',
            'base_price' => 10.00,
            'per_km' => 3.20,
            'price' => round(10.00 + ($distanceKm * 3.20), 2),
            'eta' => '6 min',
            'color' => '#F1F5F9'
        ]
    ];

    return response()->json([
        'success' => true,
        'data' => [
            'origin' => $origin,
            'destination' => $destination,
            'distance_km' => $distanceKm,
            'duration_minutes' => $durationMin,
            'categories' => $categories
        ]
    ]);
});

// Endpoint público para pré-cadastro de motorista parceiro pela Landing Page
Route::post('/api/landing/driver-register', function (\Illuminate\Http\Request $request) {
    $request->merge([
        'name' => trim((string) $request->input('name', '')),
        'phone' => trim((string) $request->input('phone', '')),
        'vehicle_model' => trim((string) $request->input('vehicle_model', '')),
    ]);

    $validated = $request->validate([
        'name' => 'required|string|min:3|max:120',
        'phone' => 'required|string|max:30',
        'gender' => 'required|in:male,female',
        'vehicle_model' => 'required|string|max:80',
        'propulsion_type' => 'required|in:electric,hybrid,combustion',
    ], [
        'name.required' => 'Informe seu nome completo.',
        'name.min' => 'O nome deve ter pelo menos 3 caracteres.',
        'name.max' => 'O nome pode ter no máximo 120 caracteres.',
        'phone.required' => 'Informe seu telefone/WhatsApp.',
        'phone.max' => 'O telefone pode ter no máximo 30 caracteres.',
        'gender.required' => 'Selecione seu gênero.',
        'gender.in' => 'Gênero inválido.',
        'vehicle_model.required' => 'Informe o modelo do veículo.',
        'vehicle_model.max' => 'O modelo do veículo pode ter no máximo 80 caracteres.',
        'propulsion_type.required' => 'Selecione o tipo de propulsão do veículo.',
        'propulsion_type.in' => 'Tipo de propulsão inválido.',
    ]);

    $slug = \Illuminate\Support\Str::slug($validated['name']);
    $uniqueSuffix = substr((string) time(), -4);
    $email = "{$slug}.{$uniqueSuffix}@parceiro.sm68.com";

    $user = \App\Models\User::create([
        'name' => $validated['name'],
        'email' => $email,
        'phone' => $validated['phone'],
        'password' => \Illuminate\Support\Facades\Hash::make('12345678'),
        'role' => 'driver',
        'status' => 'pending_approval',
    ]);

    $category = match (true) {
        $validated['gender'] === 'female' => 'eco_mulher',
        $validated['propulsion_type'] === 'hybrid' => 'eco_hibrido',
        default => 'eco_eletrico',
    };

    $driver = \App\Models\Driver::create([
        'user_id' => $user->id,
        'gender' => $validated['gender'],
        'propulsion_type' => $validated['propulsion_type'],
        'cnh_number' => 'LEAD-' . strtoupper(substr(md5((string) microtime(true)), 0, 8)),
        'vehicle_model' => $validated['vehicle_model'],
        'vehicle_plate' => 'AC' . rand(1000, 9999),
        'vehicle_color' => 'A confirmar',
        'vehicle_year' => (int) date('Y'),
        'category' => $category,
        'is_approved' => false,
        'is_online' => false,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Pré-cadastro enviado com sucesso! Nossa equipe em Rio Branco entrará em contato pelo WhatsApp.',
        'data' => [
            'driver_id' => $driver->id,
            'name' => $user->name,
            'category' => $category,
        ],
    ], 201);
});
