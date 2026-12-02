<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Product;

interface ProductRepositoryInterface
{
    /**
     * @return array{data: list<Product>, meta: array{page:int,per_page:int,total:int}}
     */
    public function paginate(int $page, int $perPage, ?string $q, string $sort): array;

    public function find(int $id): ?Product;

    public function insert(Product $product): Product;

    public function update(Product $product): Product;

    public function delete(int $id): bool;
}
