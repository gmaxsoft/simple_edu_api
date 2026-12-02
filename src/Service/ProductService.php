<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\ProductWriteDto;
use App\Exception\NotFoundException;
use App\Model\Product;
use App\Repository\ProductRepositoryInterface;

final class ProductService
{
    public function __construct(private ProductRepositoryInterface $products)
    {
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array{page:int,per_page:int,total:int}}
     */
    public function list(int $page, int $perPage, ?string $q, string $sort): array
    {
        $result = $this->products->paginate($page, $perPage, $q, $sort);

        return [
            'data' => array_map(
                static fn (Product $product): array => $product->toArray(),
                $result['data']
            ),
            'meta' => $result['meta'],
        ];
    }

    /** @return array<string, mixed> */
    public function get(int $id): array
    {
        $product = $this->products->find($id);
        if ($product === null) {
            throw new NotFoundException(sprintf('Product %d not found', $id));
        }

        return $product->toArray();
    }

    /** @return array<string, mixed> */
    public function create(ProductWriteDto $dto): array
    {
        $product = Product::createNew($dto->name, $dto->description, $dto->price);
        return $this->products->insert($product)->toArray();
    }

    /** @return array<string, mixed> */
    public function replace(int $id, ProductWriteDto $dto): array
    {
        $existing = $this->products->find($id);
        if ($existing === null) {
            throw new NotFoundException(sprintf('Product %d not found', $id));
        }

        $updated = $existing->replace($dto->name, $dto->description, $dto->price);
        return $this->products->update($updated)->toArray();
    }

    public function delete(int $id): void
    {
        if (!$this->products->delete($id)) {
            throw new NotFoundException(sprintf('Product %d not found', $id));
        }
    }
}
