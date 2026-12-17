<?php

namespace Morched\Platform\Listeners;

use Illuminate\Support\Facades\Log;
use Morched\Platform\Services\CentralClient;
use Morched\Platform\Support\ProductText;

/**
 * Keeps the shop's AI assistant in sync with its catalog (tenant mode).
 * Runs after the response is sent, so saving a product in the admin stays fast.
 */
class ProductAiSync
{
    public function saved($product): void
    {
        $id = is_object($product) ? ($product->id ?? null) : $product;

        if (! $id) {
            return;
        }

        dispatch(function () use ($id) {
            try {
                $product = app(\Webkul\Product\Repositories\ProductRepository::class)->find($id);

                if (! $product) {
                    return;
                }

                $central = app(CentralClient::class);

                if (! ProductText::isVisible($product)) {
                    $central->deleteDocument('product:'.$id);

                    return;
                }

                $central->putDocument('product:'.$id, (string) ($product->name ?: $product->sku), ProductText::build($product));
            } catch (\Throwable $e) {
                Log::warning('Morched: product sync failed: '.$e->getMessage());
            }
        })->afterResponse();
    }

    public function deleting($productId): void
    {
        $id = is_object($productId) ? ($productId->id ?? null) : $productId;

        if ($id) {
            dispatch(fn () => app(CentralClient::class)->deleteDocument('product:'.$id))->afterResponse();
        }
    }
}
