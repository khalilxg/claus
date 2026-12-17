<?php

namespace Morched\Platform\Support;

/**
 * Turns a Bagisto product into plain text for the AI assistant.
 */
final class ProductText
{
    public static function isVisible($product): bool
    {
        return (bool) ($product->status ?? false) && (bool) ($product->visible_individually ?? true);
    }

    public static function build($product): string
    {
        $clean = fn ($html) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5)));

        $price = null;

        try {
            $price = core()->formatPrice((float) $product->getTypeInstance()->getMinimalPrice());
        } catch (\Throwable) {
            $price = $product->price !== null ? core()->formatPrice((float) $product->price) : null;
        }

        $categories = '';

        try {
            $categories = $product->categories->pluck('name')->filter()->implode(', ');
        } catch (\Throwable) {
        }

        $url = rtrim((string) config('app.url'), '/').'/'.ltrim((string) $product->url_key, '/');

        $lines = array_filter([
            'Product: '.($product->name ?: $product->sku),
            'SKU: '.$product->sku,
            $price ? 'Price: '.$price : null,
            $categories ? 'Categories: '.$categories : null,
            'Link: '.$url,
            $product->short_description ? 'Summary: '.$clean($product->short_description) : null,
            $product->description ? 'Description: '.mb_substr($clean($product->description), 0, 4000) : null,
        ]);

        return implode("\n", $lines);
    }
}
