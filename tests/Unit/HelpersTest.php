<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    public function test_cantidad_quita_ceros_de_mas(): void
    {
        $this->assertSame('56', cantidad(56));
        $this->assertSame('56.2', cantidad('56.20'));
        $this->assertSame('1,234.0357', cantidad(1234.0357));
    }

    public function test_fecha_corta_en_espanol(): void
    {
        $this->assertSame('Lun 30 nov 2026', fecha_corta('2026-11-30'));
    }
}
