<?php

namespace Tests\Unit;

use App\Models\Product;
use PHPUnit\Framework\TestCase;

class ProductTest extends TestCase
{
    public function test_discount_percentage_is_rounded_from_original_and_discounted_prices(): void
    {
        $product = new Product([
            'harga_asli' => 10000,
            'harga_diskon' => 7500,
        ]);

        $this->assertSame(25, $product->diskon_persen);
    }

    public function test_discount_percentage_is_zero_when_original_price_is_zero(): void
    {
        $product = new Product([
            'harga_asli' => 0,
            'harga_diskon' => 0,
        ]);

        $this->assertSame(0, $product->diskon_persen);
    }
}
