<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Model\Product;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase
{
    public function testCreateAndReplace(): void
    {
        $product = Product::createNew('Telefon', 'Opis', 100.0);
        self::assertNull($product->id());

        $withId = $product->withId(5);
        self::assertSame(5, $withId->id());
        self::assertSame('Telefon', $withId->name());

        $replaced = $withId->replace('Nowy', null, 50.5);
        self::assertSame(5, $replaced->id());
        self::assertSame('Nowy', $replaced->name());
        self::assertNull($replaced->description());
        self::assertSame(50.5, $replaced->price());
    }

    public function testToArray(): void
    {
        $product = new Product(1, 'A', 'B', 9.99, '2026-01-01', '2026-01-02');
        $array = $product->toArray();

        self::assertSame(1, $array['id']);
        self::assertSame('A', $array['name']);
        self::assertSame(9.99, $array['price']);
    }
}
