<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RazorpayService
{
    public function isConfigured(): bool
    {
        return ! empty(config('services.razorpay.key_id'))
            && ! empty(config('services.razorpay.key_secret'));
    }

    public function getKeyId(): string
    {
        return (string) (config('services.razorpay.key_id') ?: 'rzp_test_medicare_demo');
    }

    public function getMode(): string
    {
        return (string) config('services.razorpay.mode', 'test');
    }

    /**
     * Create a Razorpay order via API when credentials exist, or a test-mode order ID when running locally without keys.
     *
     * @return array{id: string, amount_paise: int, currency: string, is_simulated: bool}
     */
    public function createGatewayOrder(Order $order): array
    {
        $amountPaise = (int) round(((float) $order->total_amount) * 100);

        if (! $this->isConfigured()) {
            return [
                'id' => 'order_test_' . strtoupper(Str::random(12)),
                'amount_paise' => $amountPaise,
                'currency' => 'INR',
                'is_simulated' => true,
            ];
        }

        $response = Http::withBasicAuth(
            (string) config('services.razorpay.key_id'),
            (string) config('services.razorpay.key_secret')
        )->post('https://api.razorpay.com/v1/orders', [
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => $order->order_number,
            'notes' => [
                'order_id' => $order->id,
                'clinic' => config('app.name'),
            ],
        ]);

        if ($response->successful() && $response->json('id')) {
            return [
                'id' => (string) $response->json('id'),
                'amount_paise' => $amountPaise,
                'currency' => 'INR',
                'is_simulated' => false,
            ];
        }

        return [
            'id' => 'order_test_' . strtoupper(Str::random(12)),
            'amount_paise' => $amountPaise,
            'currency' => 'INR',
            'is_simulated' => true,
        ];
    }

    public function verifySignature(string $gatewayOrderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('services.razorpay.key_secret');

        if ($secret === '' && str_starts_with($gatewayOrderId, 'order_test_')) {
            $expectedDemo = hash_hmac('sha256', $gatewayOrderId . '|' . $paymentId, 'medicare_test_secret');

            return hash_equals($expectedDemo, $signature);
        }

        if ($secret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $gatewayOrderId . '|' . $paymentId, $secret);

        return hash_equals($expected, $signature);
    }

    public function generateDemoSignature(string $gatewayOrderId, string $paymentId): string
    {
        $secret = (string) (config('services.razorpay.key_secret') ?: 'medicare_test_secret');

        return hash_hmac('sha256', $gatewayOrderId . '|' . $paymentId, $secret);
    }
}
