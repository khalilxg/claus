<?php

namespace Morched\Platform\Services;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Morched\Platform\Support\Manual;

/**
 * Builds the owner manual PDF with a green QR banner on top (QR opens the shop).
 */
class ManualPdf
{
    public function qrSvg(string $url, int $size = 400): string
    {
        $fill = Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 90, 40));

        $renderer = new ImageRenderer(new RendererStyle($size, 1, null, null, $fill), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($url);
    }

    public function qrDataUri(string $url, int $size = 400): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->qrSvg($url, $size));
    }

    public function logoDataUri(): ?string
    {
        $path = 'morched/brand/logo.png';

        foreach (['png', 'jpg', 'jpeg', 'webp', 'svg'] as $ext) {
            $candidate = "morched/brand/logo.{$ext}";

            if (Storage::disk('public')->exists($candidate)) {
                $path = $candidate;
                $mime = $ext === 'svg' ? 'image/svg+xml' : 'image/'.($ext === 'jpg' ? 'jpeg' : $ext);

                return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($path));
            }
        }

        return null;
    }

    public function render(string $shopName, string $shopUrl, string $adminUrl): string
    {
        $pdf = Pdf::loadView('morched::pdf.manual', [
            'shopName' => $shopName,
            'shopUrl'  => $shopUrl,
            'adminUrl' => $adminUrl,
            'qr'       => $this->qrDataUri($shopUrl),
            'logo'     => $this->logoDataUri(),
            'sections' => Manual::sections($shopUrl, $adminUrl),
            'brand'    => config('morched.brand'),
        ])->setPaper('a4');

        return $pdf->output();
    }

    public function filename(string $shopName): string
    {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($shopName)), '-') ?: 'shop';

        return "manual-{$slug}.pdf";
    }
}
