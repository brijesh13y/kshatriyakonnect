<?php

namespace YourVendor\RazorpayRoute\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RazorpayClient
{
    protected function request(): PendingRequest
    {
        $id = config('razorpay-route.key_id');
        $secret = config('razorpay-route.key_secret');

        if (!$id || !$secret) {
            throw new RuntimeException('Razorpay API credentials are not configured.');
        }

        return Http::withBasicAuth($id, $secret)
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('razorpay-route.connect_timeout', 10))
            ->timeout((int) config('razorpay-route.timeout', 30));
    }

    public function get(string $path, array $query = []): array
    {
        return $this->send('get', $path, $query);
    }

    public function post(string $path, array $payload): array
    {
        return $this->send('post', $path, $payload);
    }

    protected function send(string $method, string $path, array $payload): array
    {
        $url = rtrim(config('razorpay-route.base_url'), '/').'/'.ltrim($path, '/');
        $response = $this->request()->{$method}($url, $payload);

        if (!$response->successful()) {
            throw new RuntimeException(
                'Razorpay API error (HTTP '.$response->status().'): '.
                mb_substr($response->body(), 0, 1500)
            );
        }

        return $response->json() ?? [];
    }

    public function createOrder(int $amountPaise, string $receipt, array $notes = []): array
    {
        return $this->post('/orders', [
            'amount' => $amountPaise,
            'currency' => config('razorpay-route.currency', 'INR'),
            'receipt' => $receipt,
            'notes' => $notes,
        ]);
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->get('/payments/'.rawurlencode($paymentId));
    }

    public function createPaymentTransfer(string $paymentId, string $accountId, int $amountPaise, array $notes = []): array
    {
        return $this->post('/payments/'.rawurlencode($paymentId).'/transfers', [
            'transfers' => [[
                'account' => $accountId,
                'amount' => $amountPaise,
                'currency' => config('razorpay-route.currency', 'INR'),
                'notes' => $notes,
            ]],
        ]);
    }

    public function fetchPaymentTransfers(string $paymentId): array
    {
        return $this->get('/payments/'.rawurlencode($paymentId).'/transfers');
    }

    public function createRefund(string $paymentId, int $amountPaise, bool $reverseAll = true, array $notes = []): array
    {
        return $this->post('/payments/'.rawurlencode($paymentId).'/refund', [
            'amount' => $amountPaise,
            'reverse_all' => $reverseAll ? 1 : 0,
            'notes' => $notes,
        ]);
    }

    public function reverseTransfer(string $transferId, int $amountPaise, array $notes = []): array
    {
        return $this->post('/transfers/'.rawurlencode($transferId).'/reversals', [
            'amount' => $amountPaise,
            'notes' => $notes,
        ]);
    }

    public function createLinkedAccount(array $payload): array
    {
        // Confirm the current Route onboarding schema with Razorpay for your account/entity type.
        return $this->post('/v2/accounts', $payload);
    }

    public function fetchLinkedAccount(string $accountId): array
    {
        return $this->get('/v2/accounts/'.rawurlencode($accountId));
    }
}