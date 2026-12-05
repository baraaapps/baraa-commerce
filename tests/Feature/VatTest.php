<?php

namespace Tests\Feature;

use App\Services\VatService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VatTest extends TestCase
{
    private VatService $vat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->vat = new VatService();
    }

    #[Test]
    public function vat_rate_is_15_percent(): void
    {
        $this->assertSame(0.15, VatService::RATE);
    }

    #[Test]
    public function vat_on_net(): void
    {
        $this->assertSame(15.0, $this->vat->vatOnNet(100.0));
        $this->assertSame(0.0, $this->vat->vatOnNet(0.0));
    }

    #[Test]
    public function gross_from_net(): void
    {
        $this->assertSame(115.0, $this->vat->grossFromNet(100.0));
        $this->assertSame(0.0, $this->vat->grossFromNet(0.0));
    }

    #[Test]
    public function net_from_gross(): void
    {
        $this->assertSame(100.0, $this->vat->netFromGross(115.0));
        $this->assertSame(0.0, $this->vat->netFromGross(0.0));
    }

    #[Test]
    public function split_returns_net_vat_and_gross(): void
    {
        $split = $this->vat->split(115.0);

        $this->assertSame(['net' => 100.0, 'vat' => 15.0, 'gross' => 115.0], $split);
    }

    #[Test]
    public function rounding_is_half_up_to_two_decimals(): void
    {
        // 10.01 / 1.15 = 8.7043... -> net 8.70, vat 1.31
        $split = $this->vat->split(10.01);

        $this->assertSame(8.70, $split['net']);
        $this->assertSame(1.31, $split['vat']);
        $this->assertSame(10.01, $split['gross']);

        // net 33.33 -> vat 5.00 (33.33 * 0.15 = 4.9995 -> 5.00), gross 38.33
        $this->assertSame(5.0, $this->vat->vatOnNet(33.33));
        $this->assertSame(38.33, $this->vat->grossFromNet(33.33));
    }

    #[Test]
    public function split_parts_always_add_up_to_gross(): void
    {
        foreach ([1.00, 9.99, 99.95, 249.00, 1234.56] as $gross) {
            $split = $this->vat->split($gross);
            $this->assertSame($gross, round($split['net'] + $split['vat'], 2));
        }
    }
}
