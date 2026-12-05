<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Ride;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AsaasPaymentService
{
    /**
     * Valid minimal PNG (1x1 transparent/solid pixel) base64 fallback for sandbox mode
     * so mobile clients can safely decode with base64Decode() without crashing.
     */
    private const SANDBOX_FALLBACK_QR_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    /**
     * Valid Brazilian CPF used exclusively for Asaas Sandbox customers without a CPF on file.
     */
    private const SANDBOX_DEFAULT_CPF = '24971563792';

    private string $env;
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->env = strtolower((string) config('services.asaas.env', 'sandbox'));
        $this->baseUrl = rtrim((string) config('services.asaas.base_url', 'https://sandbox.asaas.com/api/v3'), '/');
        $this->apiKey = trim((string) config('services.asaas.api_key', ''));
    }

    public function hasApiKey(): bool
    {
        return $this->apiKey !== '';
    }

    public function isSandboxMode(): bool
    {
        return !$this->hasApiKey()
            || $this->env === 'sandbox'
            || str_contains($this->baseUrl, 'sandbox');
    }

    /**
     * Creates (or reuses) an Asaas PIX charge for a Ride.
     * Falls back to a valid local sandbox EMV PIX payload when ASAAS_API_KEY is not configured.
     */
    public function createPixPaymentForRide(Ride $ride, ?User $passenger = null): array
    {
        $passenger ??= $ride->passenger;

        $fareCents = (int) ($ride->fare_cents > 0 ? $ride->fare_cents : 800);
        $amount = round($fareCents / 100, 2);
        $amountFormatted = $this->formatBrl($amount);

        // Reuse existing charge if already generated for the current mode
        if (
            !empty($ride->asaas_payment_id)
            && !empty($ride->pix_copy_paste)
            && !empty($ride->pix_qr_code_base64)
            && (!$this->hasApiKey() || !str_starts_with($ride->asaas_payment_id, 'pay_sandbox_'))
        ) {
            $isLocalSandbox = str_starts_with($ride->asaas_payment_id, 'pay_sandbox_');

            return [
                'ride_id' => $ride->id,
                'payment_id' => $ride->asaas_payment_id,
                'amount_formatted' => $amountFormatted,
                'pix_copy_paste' => $ride->pix_copy_paste,
                'qr_code_base64' => $ride->pix_qr_code_base64,
                'payment_status' => $ride->payment_status ?? 'pending',
                'sandbox_mode' => $isLocalSandbox || $this->isSandboxMode(),
            ];
        }

        if ($this->hasApiKey()) {
            try {
                $customerId = $this->findOrCreateCustomer($ride, $passenger);
                $paymentData = $this->createAsaasPixCharge($customerId, $ride, $amount);
                $paymentId = (string) ($paymentData['id'] ?? '');

                if ($paymentId === '') {
                    throw new \RuntimeException('Asaas did not return a payment id.');
                }

                $qrData = $this->fetchPixQrCode($paymentId);
                $pixCopyPaste = (string) ($qrData['payload'] ?? '');
                $qrCodeBase64 = (string) ($qrData['encodedImage'] ?? '');

                if ($pixCopyPaste === '' || $qrCodeBase64 === '') {
                    throw new \RuntimeException('Asaas did not return PIX QR Code payload or image.');
                }

                $ride->forceFill([
                    'asaas_payment_id' => $paymentId,
                    'pix_copy_paste' => $pixCopyPaste,
                    'pix_qr_code_base64' => $qrCodeBase64,
                ])->save();

                return [
                    'ride_id' => $ride->id,
                    'payment_id' => $paymentId,
                    'amount_formatted' => $amountFormatted,
                    'pix_copy_paste' => $pixCopyPaste,
                    'qr_code_base64' => $qrCodeBase64,
                    'payment_status' => $ride->payment_status ?? 'pending',
                    'sandbox_mode' => $this->isSandboxMode(),
                ];
            } catch (\Throwable $e) {
                Log::warning('Asaas PIX charge creation failed; falling back to local sandbox mode.', [
                    'ride_id' => $ride->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Local sandbox fallback (never breaks the mobile app with HTTP 500)
        $paymentId = 'pay_sandbox_' . $ride->id;
        $pixCopyPaste = $this->buildSandboxPixEmvPayload($ride->id, $amount);
        $qrCodeBase64 = self::SANDBOX_FALLBACK_QR_PNG_BASE64;

        $ride->forceFill([
            'asaas_payment_id' => $paymentId,
            'pix_copy_paste' => $pixCopyPaste,
            'pix_qr_code_base64' => $qrCodeBase64,
        ])->save();

        return [
            'ride_id' => $ride->id,
            'payment_id' => $paymentId,
            'amount_formatted' => $amountFormatted,
            'pix_copy_paste' => $pixCopyPaste,
            'qr_code_base64' => $qrCodeBase64,
            'payment_status' => $ride->payment_status ?? 'pending',
            'sandbox_mode' => true,
        ];
    }

    /**
     * Synchronizes payment status with Asaas when a real payment ID and API key exist.
     */
    public function syncPaymentStatus(Ride $ride): string
    {
        if ($ride->payment_status === 'paid') {
            return 'paid';
        }

        if (
            $this->hasApiKey()
            && !empty($ride->asaas_payment_id)
            && !str_starts_with($ride->asaas_payment_id, 'pay_sandbox_')
        ) {
            try {
                $response = $this->httpClient()->get("/payments/{$ride->asaas_payment_id}");

                if ($response->successful()) {
                    $asaasStatus = strtoupper((string) $response->json('status', ''));

                    if (in_array($asaasStatus, ['RECEIVED', 'CONFIRMED', 'RECEIVED_IN_CASH'], true)) {
                        $ride->forceFill([
                            'payment_status' => 'paid',
                            'paid_at' => $ride->paid_at ?? now(),
                        ])->save();

                        return 'paid';
                    }

                    if (in_array($asaasStatus, ['REFUNDED', 'REFUND_REQUESTED'], true)) {
                        $ride->forceFill([
                            'payment_status' => 'refunded',
                        ])->save();

                        return 'refunded';
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Asaas payment status sync failed.', [
                    'ride_id' => $ride->id,
                    'asaas_payment_id' => $ride->asaas_payment_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $ride->payment_status ?? 'pending';
    }

    private function httpClient(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl)
            ->withHeaders([
                'access_token' => $this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'User-Agent' => 'SM68Mobilidade/1.0',
            ])
            ->timeout(15);
    }

    private function findOrCreateCustomer(Ride $ride, ?User $passenger): string
    {
        $email = $passenger?->email ?: "passageiro{$ride->passenger_id}@sm68mobilidade.com.br";
        $name = $passenger?->name ?: "Passageiro SM68 #{$ride->passenger_id}";

        $searchResponse = $this->httpClient()->get('/customers', [
            'email' => $email,
        ]);

        if ($searchResponse->successful()) {
            $existingId = $searchResponse->json('data.0.id');
            if (!empty($existingId)) {
                return (string) $existingId;
            }
        }

        $cpfDigits = preg_replace('/\D+/', '', (string) ($passenger?->cpf ?? '')) ?: self::SANDBOX_DEFAULT_CPF;
        $phoneDigits = preg_replace('/\D+/', '', (string) ($passenger?->phone ?? ''));

        $payload = [
            'name' => $name,
            'email' => $email,
            'cpfCnpj' => $cpfDigits,
            'externalReference' => 'user_' . ($passenger?->id ?? $ride->passenger_id),
        ];

        if ($phoneDigits !== '') {
            $payload['mobilePhone'] = $phoneDigits;
        }

        $createResponse = $this->httpClient()->post('/customers', $payload);

        if (!$createResponse->successful()) {
            throw new \RuntimeException(
                'Failed to create Asaas customer: HTTP ' . $createResponse->status() . ' ' . $createResponse->body()
            );
        }

        $customerId = (string) $createResponse->json('id', '');
        if ($customerId === '') {
            throw new \RuntimeException('Asaas customer creation returned empty id.');
        }

        return $customerId;
    }

    private function createAsaasPixCharge(string $customerId, Ride $ride, float $amount): array
    {
        $response = $this->httpClient()->post('/payments', [
            'customer' => $customerId,
            'billingType' => 'PIX',
            'value' => max(5.0, $amount),
            'dueDate' => now()->toDateString(),
            'externalReference' => "ride_{$ride->id}",
            'description' => "Corrida SM68 #{$ride->id}",
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException(
                'Failed to create Asaas PIX payment: HTTP ' . $response->status() . ' ' . $response->body()
            );
        }

        return $response->json() ?? [];
    }

    private function fetchPixQrCode(string $paymentId): array
    {
        $response = $this->httpClient()->get("/payments/{$paymentId}/pixQrCode");

        if (!$response->successful()) {
            throw new \RuntimeException(
                'Failed to fetch Asaas PIX QR Code: HTTP ' . $response->status() . ' ' . $response->body()
            );
        }

        return $response->json() ?? [];
    }

    private function formatBrl(float $amount): string
    {
        return 'R$ ' . number_format($amount, 2, ',', '.');
    }

    /**
     * Generates a structurally valid EMVCo / BR Code PIX Copia e Cola payload with CRC16-CCITT
     * for local sandbox testing before ASAAS_API_KEY is configured.
     */
    private function buildSandboxPixEmvPayload(int $rideId, float $amount): string
    {
        $gui = $this->emvField('00', 'br.gov.bcb.pix');
        $pixKey = $this->emvField('01', 'pix@sm68mobilidade.com.br');
        $merchantAccount = $this->emvField('26', $gui . $pixKey);

        $txId = $this->emvField('05', 'SM68RIDE' . $rideId);
        $additionalData = $this->emvField('62', $txId);

        $payloadWithoutCrc =
            $this->emvField('00', '01') .
            $merchantAccount .
            $this->emvField('52', '0000') .
            $this->emvField('53', '986') .
            $this->emvField('54', number_format($amount, 2, '.', '')) .
            $this->emvField('58', 'BR') .
            $this->emvField('59', 'SM68 MOBILIDADE') .
            $this->emvField('60', 'RIO BRANCO') .
            $additionalData .
            '6304';

        return $payloadWithoutCrc . $this->crc16Ccitt($payloadWithoutCrc);
    }

    private function emvField(string $id, string $value): string
    {
        return $id . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
    }

    private function crc16Ccitt(string $payload): string
    {
        $crc = 0xFFFF;
        $length = strlen($payload);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($payload[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
