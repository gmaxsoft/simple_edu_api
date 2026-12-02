<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Database\ConnectionFactory;
use App\Model\Product;
use App\Repository\PdoProductRepository;
use App\Tests\Support\SqliteSchema;
use PHPUnit\Framework\TestCase;

final class PdoProductRepositoryTest extends TestCase
{
    private PdoProductRepository $repository;

    protected function setUp(): void
    {
        $pdo = ConnectionFactory::createPdo('sqlite::memory:');
        SqliteSchema::migrate($pdo);
        $this->repository = new PdoProductRepository($pdo);
    }

    public function testCrudFlow(): void
    {
        $created = $this->repository->insert(Product::createNew('Telefon', 'Demo', 1999.0));
        self::assertNotNull($created->id());
        self::assertSame('Telefon', $created->name());

        $found = $this->repository->find((int) $created->id());
        self::assertNotNull($found);
        self::assertSame(1999.0, $found->price());

        $updated = $this->repository->update($found->replace('Telefon X', 'Nowy', 1899.5));
        self::assertSame('Telefon X', $updated->name());
        self::assertSame(1899.5, $updated->price());

        $page = $this->repository->paginate(1, 10, 'Telefon', 'price');
        self::assertSame(1, $page['meta']['total']);
        self::assertCount(1, $page['data']);

        self::assertTrue($this->repository->delete((int) $created->id()));
        self::assertNull($this->repository->find((int) $created->id()));
    }

    public function testSortAllowlistFallsBack(): void
    {
        $this->repository->insert(Product::createNew('B', null, 2));
        $this->repository->insert(Product::createNew('A', null, 1));

        $page = $this->repository->paginate(1, 10, null, 'DROP TABLE');
        self::assertCount(2, $page['data']);
    }
}
