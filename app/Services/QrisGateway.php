<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class QrisGateway
{
    public function createCharge(string $orderId, int $amount, int $expiryMinutes): array
    {
        $response = $this->request()->post('/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'qris' => ['acquirer' => 'gopay'],
            'custom_expiry' => [
                'expiry_duration' => $expiryMinutes,
                'unit' => 'minute',
            ],
        ])->throw()->json();

        $qrUrl = collect($response['actions'] ?? [])
            ->firstWhere('name', 'generate-qr-code')['url'] ?? null;

        if (! is_string($qrUrl) || $qrUrl === '') {
            throw new RuntimeException('Midtrans tidak mengembalikan URL QRIS.');
        }
        $qrHost = parse_url($qrUrl, PHP_URL_HOST);
        if (parse_url($qrUrl, PHP_URL_SCHEME) !== 'https' || $qrHost !== 'api.sandbox.midtrans.com') {
            throw new RuntimeException('Midtrans mengembalikan URL QR di luar Sandbox.');
        }

        return [
            'gateway_ref' => (string) ($response['order_id'] ?? $orderId),
            'payload' => $qrUrl,
            'expires_at' => now()->addMinutes($expiryMinutes),
        ];
    }

    public function checkStatus(string $orderId): array
    {
        return $this->request()->get('/v2/'.rawurlencode($orderId).'/status')
            ->throw()
            ->json();
    }

    public function qrImage(string $qrUrl): Response
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        if (parse_url($qrUrl, PHP_URL_SCHEME) !== 'https'
            || parse_url($qrUrl, PHP_URL_HOST) !== 'api.sandbox.midtrans.com') {
            throw new RuntimeException('URL QR bukan endpoint Midtrans Sandbox.');
        }

        return Http::withBasicAuth($serverKey, '')
            ->accept('image/*')
            ->timeout(15)
            ->get($qrUrl)
            ->throw();
    }

    public function cancel(string $orderId): array
    {
        return $this->request()->post('/v2/'.rawurlencode($orderId).'/cancel')
            ->throw()
            ->json();
    }

    public function hasValidSignature(array $notification): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return false;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! isset($notification[$field]) || ! is_scalar($notification[$field])) {
                return false;
            }
        }

        $expected = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].$serverKey
        );

        return hash_equals($expected, (string) $notification['signature_key']);
    }

    private function request(): PendingRequest
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        return Http::baseUrl(config('services.midtrans.base_url'))
            ->withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }
}
