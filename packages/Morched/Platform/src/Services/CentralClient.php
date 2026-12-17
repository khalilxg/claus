<?php

namespace Morched\Platform\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Used by a shop (tenant mode) to talk to legal.morched.tn.
 */
class CentralClient
{
    public function isConfigured(): bool
    {
        return filled(config('morched.tenant.subdomain')) && filled(config('morched.tenant.key'));
    }

    protected function client(): PendingRequest
    {
        return Http::baseUrl(config('morched.central_api_url').'/api/morched/tenants/'.config('morched.tenant.subdomain'))
            ->withHeaders(['X-Morched-Key' => (string) config('morched.tenant.key')])
            ->acceptJson()
            ->asJson()
            ->timeout(8);
    }

    /**
     * License status, cached. If legal.morched.tn is unreachable the last known
     * status is used, and if there is none the shop stays open (fail open).
     *
     * @return array{state: string, expires_at: ?string, days_left: ?int, pay_url: string}
     */
    public function licenseStatus(bool $forceRefresh = false): array
    {
        $fallback = [
            'state'      => 'unknown',
            'expires_at' => null,
            'days_left'  => null,
            'pay_url'    => config('morched.central_url').'/license/'.config('morched.tenant.subdomain'),
        ];

        if (! $this->isConfigured()) {
            return $fallback;
        }

        $key = 'morched.license.status';

        // A forced refresh (after paying) is allowed at most once every 10 seconds.
        if ($forceRefresh && Cache::add('morched.license.refresh-lock', 1, 10)) {
            Cache::forget($key);
        }

        return Cache::remember($key, (int) config('morched.license.status_cache_seconds', 300), function () use ($fallback) {
            try {
                $response = $this->client()->get('/status');

                if ($response->successful() && is_string($response->json('state'))) {
                    $status = [
                        'state'      => $response->json('state'),
                        'expires_at' => $response->json('expires_at'),
                        'days_left'  => $response->json('days_left'),
                        'pay_url'    => $response->json('pay_url') ?: $fallback['pay_url'],
                    ];

                    Cache::forever('morched.license.last-known', $status);

                    return $status;
                }

                Log::warning('Morched: license status request failed', ['http' => $response->status()]);
            } catch (\Throwable $e) {
                Log::warning('Morched: legal.morched.tn unreachable: '.$e->getMessage());
            }

            return Cache::get('morched.license.last-known', $fallback);
        });
    }

    public function putDocument(string $ref, string $title, string $text): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            return $this->client()->timeout(60)->put('/ai/documents/'.rawurlencode($ref), [
                'title' => $title,
                'text'  => $text,
            ])->successful();
        } catch (\Throwable $e) {
            Log::warning('Morched: AI document sync failed: '.$e->getMessage());

            return false;
        }
    }

    public function deleteDocument(string $ref): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            return $this->client()->timeout(60)->delete('/ai/documents/'.rawurlencode($ref))->successful();
        } catch (\Throwable $e) {
            Log::warning('Morched: AI document delete failed: '.$e->getMessage());

            return false;
        }
    }
}
