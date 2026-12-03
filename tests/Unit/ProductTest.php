<?php

namespace Tests\Unit;

use App\Models\Product;
use PHPUnit\Framework\TestCase;

class ProductTest extends TestCase
{
    public function test_stok_berkurang(): void
    {
        $produk = new Product(['stok' => 10]);
        $produk->kurangiStok(3);

        $this->assertSame(7, $produk->stok);
    }

    public function test_stok_tidak_cukup_melempar_error(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Product(['stok' => 2]))->kurangiStok(5);
    }
}