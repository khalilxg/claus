<?php

namespace Morched\Platform\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal Coolify v4 API client (https://coolify.io/docs/api-reference).
 */
class Coolify
{
    public function isConfigured(): bool
    {
        return filled(config('morched.coolify.url'))
            && filled(config('morched.coolify.token'))
            && filled(config('morched.coolify.project_uuid'))
            && filled(config('morched.coolify.server_uuid'));
    }

    protected function client(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Coolify is not configured (COOLIFY_URL, COOLIFY_API_TOKEN, COOLIFY_PROJECT_UUID, COOLIFY_SERVER_UUID).');
        }

        return Http::baseUrl(config('morched.coolify.url').'/api/v1')
            ->withToken(config('morched.coolify.token'))
            ->acceptJson()
            ->asJson()
            ->timeout(60);
    }

    /**
     * Create a shop from the prebuilt shop image. Returns the application uuid.
     */
    public function createShopApplication(string $name, string $domain): string
    {
        $response = $this->client()->post('/applications/dockerimage', [
            'project_uuid'               => config('morched.coolify.project_uuid'),
            'server_uuid'                => config('morched.coolify.server_uuid'),
            'environment_name'           => config('morched.coolify.environment_name'),
            'docker_registry_image_name' => config('morched.coolify.image'),
            'docker_registry_image_tag'  => config('morched.coolify.image_tag'),
            'ports_exposes'              => (string) config('morched.coolify.port'),
            'name'                       => $name,
            'description'                => 'Morched shop (created automatically)',
            'domains'                    => $domain,
            'is_force_https_enabled'     => true,
            'instant_deploy'             => false,
        ]);

        if (! $response->successful() || ! $response->json('uuid')) {
            throw new RuntimeException('Coolify: could not create application: '.$this->error($response));
        }

        return (string) $response->json('uuid');
    }

    /**
     * @param  array<string, string>  $env
     */
    public function setEnvironment(string $appUuid, array $env): void
    {
        $data = [];

        foreach ($env as $key => $value) {
            $data[] = ['key' => $key, 'value' => (string) $value, 'is_preview' => false, 'is_literal' => true];
        }

        $response = $this->client()->patch("/applications/{$appUuid}/envs/bulk", ['data' => $data]);

        if (! $response->successful()) {
            throw new RuntimeException('Coolify: could not set environment: '.$this->error($response));
        }
    }

    /**
     * Keep the shop's uploads and logs across redeploys.
     */
    public function addPersistentStorage(string $appUuid, string $name, string $mountPath): void
    {
        $response = $this->client()->post("/applications/{$appUuid}/storages", [
            'type'       => 'persistent',
            'name'       => $name,
            'mount_path' => $mountPath,
        ]);

        // 409/422 when it already exists after a retry is fine.
        if (! $response->successful() && ! in_array($response->status(), [409, 422], true)) {
            throw new RuntimeException('Coolify: could not add storage: '.$this->error($response));
        }
    }

    public function start(string $appUuid): void
    {
        $response = $this->client()->post("/applications/{$appUuid}/start");

        if (! $response->successful()) {
            throw new RuntimeException('Coolify: could not start application: '.$this->error($response));
        }
    }

    /**
     * Redeploy (pulls the image tag again).
     */
    public function redeploy(string $appUuid): void
    {
        $response = $this->client()->post('/deploy?uuid='.rawurlencode($appUuid).'&force=false');

        if (! $response->successful()) {
            throw new RuntimeException('Coolify: could not redeploy: '.$this->error($response));
        }
    }

    public function stop(string $appUuid): void
    {
        $this->client()->post("/applications/{$appUuid}/stop");
    }

    public function delete(string $appUuid): void
    {
        $response = $this->client()->delete("/applications/{$appUuid}", [
            'delete_configurations'      => true,
            'delete_volumes'             => true,
            'docker_cleanup'             => true,
            'delete_connected_networks'  => false,
        ]);

        if (! $response->successful() && $response->status() !== 404) {
            throw new RuntimeException('Coolify: could not delete application: '.$this->error($response));
        }
    }

    protected function error($response): string
    {
        return 'HTTP '.$response->status().' '.mb_substr((string) $response->body(), 0, 300);
    }
}
