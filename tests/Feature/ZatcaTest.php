<?php

namespace Tests\Feature;

use App\Services\ZatcaService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ZatcaTest extends TestCase
{
    private ZatcaService $zatca;

    protected function setUp(): void
    {
        parent::setUp();
        $this->zatca = new ZatcaService();
    }

    /**
     * Decode a base64 TLV payload into [tag => value] pairs.
     */
    private function decodeTlv(string $base64): array
    {
        $bytes = base64_decode($base64, true);
        $this->assertNotFalse($bytes);

        $fields = [];
        $offset = 0;

        while ($offset < strlen($bytes)) {
            $tag = ord($bytes[$offset]);
            $length = ord($bytes[$offset + 1]);
            $value = substr($bytes, $offset + 2, $length);
            $fields[$tag] = $value;
            $offset += 2 + $length;
        }

        return $fields;
    }

    #[Test]
    public function tlv_encodes_all_five_tags_with_correct_values(): void
    {
        $base64 = $this->zatca->tlv(
            'متجر براعة',
            '300000000000003',
            '2026-12-05T12:00:00Z',
            115.00,
            15.00,
        );

        $fields = $this->decodeTlv($base64);

        $this->assertCount(5, $fields);
        $this->assertSame('متجر براعة', $fields[1]);
        $this->assertSame('300000000000003', $fields[2]);
        $this->assertSame('2026-12-05T12:00:00Z', $fields[3]);
        $this->assertSame('115.00', $fields[4]);
        $this->assertSame('15.00', $fields[5]);
    }

    #[Test]
    public function tlv_length_is_in_bytes_not_characters(): void
    {
        // «متجر براعة» is 10 Arabic chars but 19 UTF-8 bytes.
        $base64 = $this->zatca->tlv('متجر براعة', '300000000000003', '2026-12-05T12:00:00Z', 115.00, 15.00);
        $bytes = base64_decode($base64, true);

        $this->assertSame(1, ord($bytes[0]));   // tag 1
        $this->assertSame(19, ord($bytes[1]));  // length in bytes, not 10 chars
    }

    #[Test]
    public function tlv_output_is_valid_base64(): void
    {
        $base64 = $this->zatca->tlv('Store', '300000000000003', '2026-12-05T12:00:00Z', 230.00, 30.00);

        $this->assertNotFalse(base64_decode($base64, true));
        $this->assertSame('230.00', $this->decodeTlv($base64)[4]);
        $this->assertSame('30.00', $this->decodeTlv($base64)[5]);
    }

    #[Test]
    public function qr_svg_returns_svg_markup(): void
    {
        $base64 = $this->zatca->tlv('متجر براعة', '300000000000003', '2026-12-05T12:00:00Z', 115.00, 15.00);

        $svg = $this->zatca->qrSvg($base64);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
    }
}
