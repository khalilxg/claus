<?php

namespace Morched\Platform\Services;

use Illuminate\Support\Facades\DB;
use Morched\Platform\Models\AiDocument;
use Morched\Platform\Models\Tenant;

/**
 * Central side: keeps one document per (shop, ref) in the shop's AnythingLLM workspace.
 * Replacing a document uploads the new text, swaps the embeddings, then removes the old file.
 */
class AiKnowledge
{
    public function __construct(protected AnythingLlm $llm) {}

    public function put(Tenant $tenant, string $ref, string $title, string $text): void
    {
        if (! $tenant->llm_workspace_slug || ! $this->llm->isConfigured()) {
            return;
        }

        $location = $this->llm->uploadText($title, $text);

        $old = AiDocument::where('tenant_id', $tenant->id)->where('ref', $ref)->value('location');

        $this->llm->updateEmbeddings($tenant->llm_workspace_slug, [$location], $old ? [$old] : []);

        DB::transaction(function () use ($tenant, $ref, $location) {
            AiDocument::updateOrCreate(['tenant_id' => $tenant->id, 'ref' => $ref], ['location' => $location]);
        });

        if ($old) {
            $this->llm->removeDocuments([$old]);
        }
    }

    public function delete(Tenant $tenant, string $ref): void
    {
        $doc = AiDocument::where('tenant_id', $tenant->id)->where('ref', $ref)->first();

        if (! $doc) {
            return;
        }

        if ($tenant->llm_workspace_slug && $this->llm->isConfigured()) {
            $this->llm->updateEmbeddings($tenant->llm_workspace_slug, [], [$doc->location]);
            $this->llm->removeDocuments([$doc->location]);
        }

        $doc->delete();
    }
}
