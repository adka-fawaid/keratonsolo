<?php

namespace App\Services;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class TicketQrCodeService
{
    public function dataUri(string $ticketToken): string
    {
        $qrCode = new QrCode(
            data: $ticketToken,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 220,
            margin: 8,
        );
        $svg = (new SvgWriter)->write($qrCode)->getString();

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
