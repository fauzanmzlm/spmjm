<?php

namespace App\Support\Workflow;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode as QrCodeWriter;
use chillerlan\QRCode\QROptions;

/**
 * The code on an issued document that opens its public verification page.
 */
class QrCode
{
    /**
     * A data URI, ready for the PDF templates.
     */
    public static function png(string $url): string
    {
        return (new QrCodeWriter(new QROptions([
            'eccLevel' => EccLevel::M,
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'scale' => 12,
            'addQuietzone' => false,
            'imageTransparent' => false,
        ])))->render($url);
    }
}
