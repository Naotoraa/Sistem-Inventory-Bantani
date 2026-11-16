<?php

use PHPUnit\Framework\TestCase;

class BarangTest extends TestCase
{
    public function testPenjumlahan()
    {
        $hasil = 2 + 3;
        $this->assertEquals(5, $hasil);
    }
}
