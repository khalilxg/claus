<?php

namespace Morched\Platform\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Flouci Payment API v2 (https://docs.flouci.com).
 * Auth: "Authorization: Bearer PUBLIC_KEY:PRIVATE_KEY". Amounts are strings in millimes.
 */
class Flouci
{
    public function isConfigured(): bool
    {
        return filled(config('morched.flouci.public_key')) && filled(config('morched.flouci.private_key'));
    }

    protected function client(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Flouci is not configured (FLOUCI_PUBLIC_KEY / FLOUCI_PRIVATE_KEY).');
        }

        return Http::withToken(config('morched.flouci.public_key').':'.config('morched.flouci.private_key'))
            ->acceptJson()
            ->timeout(25)
            ->retry(2, 500, throw: false);
    }

    /**
     * @return array{payment_id: string, link: string}
     */
    public function generatePayment(int $amountMillimes, string $trackingId, string $successUrl, string $failUrl, ?string $webhookUrl = null): array
    {
        $body = [
            'amount'                => (string) $amountMillimes,
            'success_link'          => $successUrl,
            'fail_link'             => $failUrl,
            'developer_tracking_id' => $trackingId,
            'accept_card'           => (bool) config('morched.flouci.accept_card', true),
            'session_timeout_secs'  => 1800,
        ];

        if ($webhookUrl) {
            $body['webhook'] = $webhookUrl;
            $body['webhook_version'] = 1; // GET with payment_id; we always confirm with verify_payment
        }

        $response = $this->client()->post(config('morched.flouci.base_url').'/generate_payment', $body);

        $result = $response->json('result') ?? [];

        if (! $response->successful() || empty($result['success']) || empty($result['payment_id']) || empty($result['link'])) {
            throw new RuntimeException('Flouci could not create the payment (HTTP '.$response->status().').');
        }

        return ['payment_id' => (string) $result['payment_id'], 'link' => (string) $result['link']];
    }

    /**
     * @return array{paid: bool, amount: int|null, tracking_id: string|null, status: string|null}
     */
    public function verifyPayment(string $paymentId): array
    {
        $response = $this->client()->get(config('morched.flouci.base_url').'/verify_payment/'.rawurlencode($paymentId));

        $json = $response->json() ?? [];

        if (! $response->successful() || empty($json['success'])) {
            return ['paid' => false, 'amount' => null, 'tracking_id' => null, 'status' => null];
        }

        $result = $json['result'] ?? [];
        $status = isset($result['status']) ? strtoupper((string) $result['status']) : null;

        return [
            'paid'        => $status === 'SUCCESS',
            'amount'      => isset($result['amount']) ? (int) $result['amount'] : null,
            'tracking_id' => $result['developer_tracking_id'] ?? null,
            'status'      => $status,
        ];
    }
}
