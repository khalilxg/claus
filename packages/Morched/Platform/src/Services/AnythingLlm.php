<?php

namespace Morched\Platform\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * AnythingLLM developer API (/api/v1). Used only on legal.morched.tn:
 * shops never get the API key, they send their data through the central API.
 */
class AnythingLlm
{
    public function isConfigured(): bool
    {
        return filled(config('morched.anythingllm.url')) && filled(config('morched.anythingllm.api_key'));
    }

    protected function client(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('AnythingLLM is not configured (ANYTHINGLLM_URL / ANYTHINGLLM_API_KEY).');
        }

        return Http::baseUrl(config('morched.anythingllm.url').'/api/v1')
            ->withToken(config('morched.anythingllm.api_key'))
            ->acceptJson()
            ->asJson()
            ->timeout(60);
    }

    public function createWorkspace(string $name, string $systemPrompt): string
    {
        $response = $this->client()->post('/workspace/new', [
            'name'         => $name,
            'openAiPrompt' => $systemPrompt,
            'chatMode'     => 'chat',
            'openAiTemp'   => 0.4,
        ]);

        $slug = $response->json('workspace.slug');

        if (! $response->successful() || ! $slug) {
            throw new RuntimeException('AnythingLLM: could not create workspace (HTTP '.$response->status().').');
        }

        return (string) $slug;
    }

    public function deleteWorkspace(string $slug): void
    {
        $this->client()->delete('/workspace/'.rawurlencode($slug));
    }

    /**
     * @param  string[]  $allowedDomains
     */
    public function createEmbed(string $workspaceSlug, array $allowedDomains): string
    {
        $response = $this->client()->post('/embed/new', [
            'workspace_slug'             => $workspaceSlug,
            'chat_mode'                  => 'chat',
            'allowlist_domains'          => array_values($allowedDomains),
            'allow_model_override'       => false,
            'allow_temperature_override' => false,
            'allow_prompt_override'      => false,
            'max_chats_per_day'          => config('morched.anythingllm.max_chats_per_day'),
            'max_chats_per_session'      => config('morched.anythingllm.max_chats_per_session'),
        ]);

        $uuid = $response->json('embed.uuid');

        if (! $response->successful() || ! $uuid) {
            throw new RuntimeException('AnythingLLM: could not create embed widget (HTTP '.$response->status().').');
        }

        return (string) $uuid;
    }

    /**
     * Upload a text document and return its location (e.g. custom-documents/raw-...json).
     */
    public function uploadText(string $title, string $text): string
    {
        $response = $this->client()->post('/document/raw-text', [
            'textContent' => $text,
            'metadata'    => ['title' => mb_substr($title, 0, 200)],
        ]);

        $location = $response->json('documents.0.location');

        if (! $response->successful() || ! $location) {
            throw new RuntimeException('AnythingLLM: could not upload document (HTTP '.$response->status().').');
        }

        return (string) $location;
    }

    /**
     * @param  string[]  $adds
     * @param  string[]  $deletes
     */
    public function updateEmbeddings(string $workspaceSlug, array $adds = [], array $deletes = []): void
    {
        $response = $this->client()->post('/workspace/'.rawurlencode($workspaceSlug).'/update-embeddings', [
            'adds'    => array_values($adds),
            'deletes' => array_values($deletes),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('AnythingLLM: could not update embeddings (HTTP '.$response->status().').');
        }
    }

    /**
     * @param  string[]  $locations
     */
    public function removeDocuments(array $locations): void
    {
        if ($locations) {
            $this->client()->delete('/system/remove-documents', ['names' => array_values($locations)]);
        }
    }
}
