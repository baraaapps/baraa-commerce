<?php

namespace App\Services;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * ZATCA e-invoicing QR (TLV) helpers.
 *
 * TLV format: tag (1 byte) + length in BYTES (1 byte) + value (UTF-8 bytes),
 * tags 1-5: seller name, VAT number, timestamp, total incl. VAT, VAT amount.
 * The whole payload is base64-encoded.
 */
class ZatcaService
{
    public function tlv(
        string $sellerName,
        string $vatNumber,
        string $timestamp,
        float $totalInclVat,
        float $vatAmount,
    ): string {
        $payload = ''
            .$this->field(1, $sellerName)
            .$this->field(2, $vatNumber)
            .$this->field(3, $timestamp)
            .$this->field(4, number_format($totalInclVat, 2, '.', ''))
            .$this->field(5, number_format($vatAmount, 2, '.', ''));

        return base64_encode($payload);
    }

    /**
     * Render the TLV base64 payload as an SVG QR code.
     * Returns '' on any failure.
     */
    public function qrSvg(string $tlvBase64): string
    {
        try {
            return (string) QrCode::format('svg')->size(200)->generate($tlvBase64);
        } catch (\Throwable) {
            return '';
        }
    }

    private function field(int $tag, string $value): string
    {
        return chr($tag).chr(strlen($value)).$value;
    }
}
