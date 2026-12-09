<?php

namespace App\Services;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    public function svg(string $payload, int $size = 168): string
    {
        $svg = (new Writer(
            new ImageRenderer(
                new RendererStyle(
                    $size,
                    1,
                    null,
                    null,
                    Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(15, 23, 42)),
                ),
                new SvgImageBackEnd,
            ),
        ))->writeString($payload);

        $newlinePos = strpos($svg, "\n");

        return $newlinePos !== false ? trim(substr($svg, $newlinePos + 1)) : trim($svg);
    }
}
