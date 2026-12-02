<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Product;
use PDO;

final class PdoProductRepository implements ProductRepositoryInterface
{
    private const SORT_ALLOWLIST = [
        'id' => 'id',
        'name' => 'name',
        'price' => 'price',
        '-id' => 'id DESC',
        '-name' => 'name DESC',
        '-price' => 'price DESC',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public function paginate(int $page, int $perPage, ?string $q, string $sort): array
    {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $offset = ($page - 1) * $perPage;

        if (!isset(self::SORT_ALLOWLIST[$sort])) {
            $sort = 'id';
        }
        $orderBy = self::SORT_ALLOWLIST[$sort];

        $where = '';
        $params = [];
        if ($q !== null && $q !== '') {
            $where = 'WHERE name LIKE :q OR description LIKE :q';
            $params['q'] = '%' . $q . '%';
        }

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM products {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT id, name, description, price, created_at, updated_at
                FROM products
                {$where}
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $data = [];
        foreach ($stmt->fetchAll() as $row) {
            $data[] = $this->mapRow($row);
        }

        return [
            'data' => $data,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }

    public function find(int $id): ?Product
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, description, price, created_at, updated_at
             FROM products WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->mapRow($row);
    }

    public function insert(Product $product): Product
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (name, description, price) VALUES (:name, :description, :price)'
        );
        $stmt->execute([
            'name' => $product->name(),
            'description' => $product->description(),
            'price' => $product->price(),
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $created = $this->find($id);
        if ($created === null) {
            throw new \RuntimeException('Failed to read inserted product');
        }

        return $created;
    }

    public function update(Product $product): Product
    {
        if ($product->id() === null) {
            throw new \InvalidArgumentException('Product id required for update');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE products
             SET name = :name, description = :description, price = :price
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $product->id(),
            'name' => $product->name(),
            'description' => $product->description(),
            'price' => $product->price(),
        ]);

        $updated = $this->find($product->id());
        if ($updated === null) {
            throw new \RuntimeException('Failed to read updated product');
        }

        return $updated;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /** @param array<string, mixed> $row */
    private function mapRow(array $row): Product
    {
        return new Product(
            id: (int) $row['id'],
            name: (string) $row['name'],
            description: $row['description'] !== null ? (string) $row['description'] : null,
            price: (float) $row['price'],
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
            updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
        );
    }
}
