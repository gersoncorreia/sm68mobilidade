<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use App\Services\DashboardService;
use App\Services\DriverService;
use App\Services\RideService;
use App\Services\FinanceAndPricingService;
use App\Models\PricingRule;
use App\Models\Coupon;
use App\Models\AppSetting;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly DriverService $driverService,
        private readonly RideService $rideService,
        private readonly FinanceAndPricingService $financeService
    ) {}

    public function index(): View
    {
        return view('admin.dashboard');
    }

    public function stats(): JsonResponse
    {
        return response()->json([
            'success' => true,
            ...$this->dashboardService->getStats()
        ]);
    }

    public function getDrivers(Request $request): JsonResponse
    {
        $drivers = $this->driverService->listDrivers(
            $request->input('search'),
            $request->input('status')
        );

        return response()->json(['success' => true, 'drivers' => $drivers]);
    }

    public function approveDriver(int $id): JsonResponse
    {
        $driver = $this->driverService->approve($id);
        return response()->json([
            'success' => true, 
            'message' => "Motorista aprovado com sucesso!"
        ]);
    }

    public function toggleDriverBlock(int $id): JsonResponse
    {
        $result = $this->driverService->toggleBlock($id);
        $msg = ($result['status'] === 'suspended') ? 'Motorista bloqueado.' : 'Motorista reativado.';
        return response()->json(['success' => true, 'message' => $msg]);
    }

    public function getRides(Request $request): JsonResponse
    {
        $rides = $this->rideService->listRides(
            $request->input('status'),
            $request->input('category')
        );

        return response()->json(['success' => true, 'rides' => $rides]);
    }

    public function cancelRide(Request $request, int $id): JsonResponse
    {
        $this->rideService->cancel($id, $request->input('reason'));
        return response()->json(['success' => true, 'message' => 'Corrida cancelada com sucesso.']);
    }

    public function getPricing(): JsonResponse
    {
        return response()->json(['success' => true, 'pricing' => PricingRule::orderBy('id')->get()]);
    }

    public function createPricing(Request $request): JsonResponse
    {
        $rule = $this->financeService->createPricing($request->all());
        return response()->json(['success' => true, 'rule' => $rule, 'message' => "Categoria {$rule->name} criada com sucesso!"]);
    }

    public function updatePricing(Request $request, int $id): JsonResponse
    {
        $rule = $this->financeService->updatePricing($id, $request->all());
        return response()->json(['success' => true, 'message' => "Categoria {$rule->name} atualizada!"]);
    }

    public function togglePricing(int $id): JsonResponse
    {
        $isActive = $this->financeService->togglePricing($id);
        return response()->json(['success' => true, 'is_active' => $isActive, 'message' => 'Status da categoria atualizado!']);
    }

    public function getCoupons(): JsonResponse
    {
        return response()->json(['success' => true, 'coupons' => Coupon::latest()->get()]);
    }

    public function createCoupon(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|unique:coupons,code|max:20',
            'discount_type' => 'required|in:percentage,fixed_amount',
            'discount_value' => 'required|numeric|min:1',
            'usage_limit' => 'required|integer|min:1',
        ]);

        $coupon = $this->financeService->createCoupon($request->all());
        return response()->json(['success' => true, 'coupon' => $coupon, 'message' => "Cupom {$coupon->code} criado!"]);
    }

    public function toggleCoupon(int $id): JsonResponse
    {
        $isActive = $this->financeService->toggleCoupon($id);
        return response()->json(['success' => true, 'is_active' => $isActive]);
    }

    public function getFinancial(): JsonResponse
    {
        $data = $this->financeService->getFinancialOverview();
        return response()->json(['success' => true, ...$data]);
    }

    public function getSettings(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'require_driver_docs_approval' => AppSetting::getBool('require_driver_docs_approval', false),
        ]);
    }

    public function toggleDriverDocs(): JsonResponse
    {
        $current = AppSetting::getBool('require_driver_docs_approval', false);
        $newValue = !$current;
        AppSetting::setValue('require_driver_docs_approval', $newValue ? 'true' : 'false');

        $message = $newValue
            ? 'Exigência de documentos e aprovação manual ATIVADA para novos motoristas.'
            : 'Aprovação automática (Modo Testes) ATIVADA para novos motoristas.';

        return response()->json([
            'success' => true,
            'require_driver_docs_approval' => $newValue,
            'message' => $message,
        ]);
    }
}
