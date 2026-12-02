<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\ProductWriteDto;
use App\Exception\NotFoundException;
use App\Model\Product;
use App\Repository\ProductRepositoryInterface;
use App\Service\ProductService;
use PHPUnit\Framework\TestCase;

final class ProductServiceTest extends TestCase
{
    public function testGetThrowsWhenMissing(): void
    {
        $repo = $this->createMock(ProductRepositoryInterface::class);
        $repo->method('find')->with(99)->willReturn(null);

        $service = new ProductService($repo);

        $this->expectException(NotFoundException::class);
        $service->get(99);
    }

    public function testCreateDelegatesToRepository(): void
    {
        $repo = $this->createMock(ProductRepositoryInterface::class);
        $repo->expects(self::once())
            ->method('insert')
            ->willReturnCallback(static function (Product $product): Product {
                return $product->withId(1);
            });

        $service = new ProductService($repo);
        $result = $service->create(new ProductWriteDto('Telefon', null, 10.0));

        self::assertSame(1, $result['id']);
        self::assertSame('Telefon', $result['name']);
    }
}
