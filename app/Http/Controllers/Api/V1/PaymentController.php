<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Ride;
use App\Models\User;
use App\Services\AsaasPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class PaymentController extends Controller
{
    public function __construct(
        private readonly AsaasPaymentService $asaasPaymentService
    ) {}

    /**
     * POST /api/v1/rides/{id}/pay-pix
     */
    public function payPix(Request $request, int $id): JsonResponse
    {
        $ride = Ride::with('passenger')->find($id);

        if (!$ride) {
            return response()->json([
                'success' => false,
                'message' => 'Corrida não encontrada.',
            ], 404);
        }

        $passenger = $ride->passenger
            ?? $this->resolveAuthenticatedUser($request)
            ?? User::where('role', 'passenger')->first();

        $paymentData = $this->asaasPaymentService->createPixPaymentForRide($ride, $passenger);

        return response()->json([
            'success' => true,
            'data' => $paymentData,
        ]);
    }

    /**
     * GET /api/v1/rides/{id}/payment-status
     */
    public function paymentStatus(int $id): JsonResponse
    {
        $ride = Ride::find($id);

        if (!$ride) {
            return response()->json([
                'success' => false,
                'message' => 'Corrida não encontrada.',
            ], 404);
        }

        $status = $this->asaasPaymentService->syncPaymentStatus($ride);
        $ride->refresh();

        return response()->json([
            'success' => true,
            'data' => [
                'ride_id' => $ride->id,
                'payment_status' => $status,
                'paid_at' => $ride->paid_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * POST /api/v1/rides/{id}/simulate-pix-paid
     */
    public function simulatePixPaid(int $id): JsonResponse
    {
        $ride = Ride::find($id);

        $isSandboxAllowed = $this->asaasPaymentService->isSandboxMode()
            || !app()->isProduction()
            || ($ride !== null && str_starts_with((string) $ride->asaas_payment_id, 'pay_sandbox_'));

        if (!$isSandboxAllowed) {
            return response()->json([
                'success' => false,
                'message' => 'Simulação de pagamento PIX permitida apenas em ambiente sandbox.',
            ], 403);
        }

        if (!$ride) {
            return response()->json([
                'success' => false,
                'message' => 'Corrida não encontrada.',
            ], 404);
        }

        $ride->forceFill([
            'payment_status' => 'paid',
            'paid_at' => $ride->paid_at ?? now(),
            'asaas_payment_id' => $ride->asaas_payment_id ?: ('pay_sandbox_' . $ride->id),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Pagamento PIX confirmado (modo sandbox).',
            'data' => [
                'ride_id' => $ride->id,
                'payment_status' => $ride->payment_status,
                'paid_at' => $ride->paid_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * POST /api/v1/webhooks/asaas
     */
    public function webhookAsaas(Request $request): JsonResponse
    {
        $expectedToken = trim((string) config('services.asaas.webhook_token', ''));

        if ($expectedToken !== '') {
            $receivedToken = trim((string) $request->header('asaas-access-token', ''));
            if ($receivedToken === '' || !hash_equals($expectedToken, $receivedToken)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Webhook não autorizado.',
                ], 401);
            }
        }

        $event = strtoupper((string) $request->input('event', ''));
        $payment = $request->input('payment', []);

        if (!is_array($payment)) {
            return response()->json([
                'success' => true,
                'message' => 'Webhook recebido.',
            ]);
        }

        if (in_array($event, ['PAYMENT_RECEIVED', 'PAYMENT_CONFIRMED'], true)) {
            $asaasPaymentId = isset($payment['id']) ? (string) $payment['id'] : null;
            $externalReference = isset($payment['externalReference']) ? (string) $payment['externalReference'] : null;

            $ride = null;

            if (!empty($asaasPaymentId)) {
                $ride = Ride::where('asaas_payment_id', $asaasPaymentId)->first();
            }

            if (!$ride && !empty($externalReference) && preg_match('/^ride_(\d+)$/', $externalReference, $matches)) {
                $ride = Ride::find((int) $matches[1]);
            }

            if ($ride) {
                $ride->forceFill([
                    'payment_status' => 'paid',
                    'paid_at' => $ride->paid_at ?? now(),
                    'asaas_payment_id' => $ride->asaas_payment_id ?: $asaasPaymentId,
                ])->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Pagamento confirmado via webhook Asaas.',
                    'data' => [
                        'ride_id' => $ride->id,
                        'payment_status' => $ride->payment_status,
                        'paid_at' => $ride->paid_at?->toIso8601String(),
                    ],
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Webhook recebido.',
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
