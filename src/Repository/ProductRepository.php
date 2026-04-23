<?php

declare(strict_types = 1);

namespace Raketa\BackendTestTask\Repository;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Raketa\BackendTestTask\Domain\Exception\ProductNotFoundException;
use Raketa\BackendTestTask\Repository\Entity\Product;

class ProductRepository
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    public function getByUuid(string $uuid): Product
    {
        $row = $this->connection->fetchAssociative(
            'SELECT id, uuid, is_active, category, name, description, thumbnail, price
             FROM products
             WHERE uuid = :uuid
             LIMIT 1',
            ['uuid' => $uuid],
        );

        if ($row === false) {
            throw new ProductNotFoundException(sprintf('Product with uuid "%s" not found', $uuid));
        }

        return $this->make($row);
    }

    public function getByCategory(string $category): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, uuid, is_active, category, name, description, thumbnail, price
             FROM products
             WHERE is_active = :isActive
               AND category = :category',
            [
                'isActive' => 1,
                'category' => $category,
            ],
        );

        return array_map(
            fn (array $row): Product => $this->make($row),
            $rows,
        );
    }

    /**
     * @param list<string> $uuids
     * @return array<string, Product>
     */
    public function getByUuids(array $uuids): array
    {
        if ($uuids === []) {
            return [];
        }

        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, uuid, is_active, category, name, description, thumbnail, price
             FROM products
             WHERE uuid IN (:uuids)',
            ['uuids' => array_values(array_unique($uuids))],
            ['uuids' => ArrayParameterType::STRING],
        );

        $map = [];
        foreach ($rows as $row) {
            $product = $this->make($row);
            $map[$product->getUuid()] = $product;
        }

        return $map;
    }

    public function make(array $row): Product
    {
        return new Product(
            (int)$row['id'],
            (string)$row['uuid'],
            (bool)$row['is_active'],
            (string)$row['category'],
            (string)$row['name'],
            (string)($row['description'] ?? ''),
            (string)($row['thumbnail'] ?? ''),
            (string)$row['price'],
        );
    }
}
