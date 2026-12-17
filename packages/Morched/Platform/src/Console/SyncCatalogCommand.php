<?php

namespace Morched\Platform\Console;

use Illuminate\Console\Command;
use Morched\Platform\Services\CentralClient;
use Morched\Platform\Support\ProductText;
use Webkul\Product\Models\Product;

/**
 * Tenant: send the whole catalog to the shop's AI assistant (e.g. after an import).
 */
class SyncCatalogCommand extends Command
{
    protected $signature = 'morched:sync-catalog';

    protected $description = 'Send every product to the AI assistant.';

    public function handle(CentralClient $central): int
    {
        if (! $central->isConfigured()) {
            $this->warn('This shop is not connected to legal.morched.tn (tenant mode only).');

            return self::SUCCESS;
        }

        $count = 0;

        Product::query()->chunkById(50, function ($products) use ($central, &$count) {
            foreach ($products as $product) {
                if (ProductText::isVisible($product)) {
                    $central->putDocument('product:'.$product->id, (string) ($product->name ?: $product->sku), ProductText::build($product));
                    $count++;
                } else {
                    $central->deleteDocument('product:'.$product->id);
                }
            }
        });

        $this->info("Products sent: {$count}");

        return self::SUCCESS;
    }
}
