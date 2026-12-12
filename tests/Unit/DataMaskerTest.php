<?php

namespace Tests\Unit;

use App\Support\DataMasker;
use PHPUnit\Framework\TestCase;

class DataMaskerTest extends TestCase
{
    public function test_masks_whatsapp_numbers_and_preserves_indonesian_country_prefix(): void
    {
        $this->assertSame('0812****7890', DataMasker::mask('0812-3456 7890'));
        $this->assertSame('+628123****7890', DataMasker::mask('+62 812-3456-7890'));
    }

    public function test_masks_short_numbers_aggressively(): void
    {
        $this->assertSame('*******', DataMasker::mask('123-4567'));
        $this->assertSame('12****78', DataMasker::mask('12345678'));
    }

    public function test_returns_dash_for_empty_values(): void
    {
        $this->assertSame('-', DataMasker::mask(null));
        $this->assertSame('-', DataMasker::mask('  -  '));
    }
}
