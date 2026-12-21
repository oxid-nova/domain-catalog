<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Tests\Support;

use Doctrine\DBAL\Connection;

/**
 * Rows of the catalog tables for a test. The module has no write path yet (the bulk import is sprint 11).
 */
final readonly class Seed
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param array<string, mixed> $values columns of "catalog_products" that differ from the default product
     *
     * @return int the ID of the new product
     */
    public function product(string $sku, array $values = []): int
    {
        $this->connection->insert('catalog_products', $values + [
            'sku' => $sku,
            'active' => 1,
            'updated_at' => '2026-12-01 10:00:00',
        ]);
        $id = (int) $this->connection->lastInsertId();
        $this->text($id, 'en', 'Product ' . $sku);

        return $id;
    }

    public function text(int $product, string $language, string $name, ?string $description = null): void
    {
        $this->connection->insert('catalog_product_texts', [
            'product_id' => $product,
            'language' => $language,
            'name' => $name,
            'description' => $description,
        ]);
    }

    public function attribute(int $product, string $name, mixed $value): void
    {
        $this->connection->insert('catalog_product_attributes', [
            'product_id' => $product,
            'name' => $name,
            'value' => json_encode($value, JSON_THROW_ON_ERROR),
        ]);
    }

    public function media(int $product, int $position, string $url): void
    {
        $this->connection->insert('catalog_product_media', [
            'product_id' => $product,
            'position' => $position,
            'url' => $url,
        ]);
    }

    /**
     * @return int the ID of the new category
     */
    public function category(string $key, ?string $parentKey = null, int $position = 0): int
    {
        $this->connection->insert('catalog_categories', [
            'category_key' => $key,
            'parent_key' => $parentKey,
            'position' => $position,
        ]);
        $id = (int) $this->connection->lastInsertId();
        $this->connection->insert('catalog_category_texts', [
            'category_id' => $id,
            'language' => 'en',
            'name' => 'Category ' . $key,
        ]);

        return $id;
    }

    public function assign(int $product, int $category): void
    {
        $this->connection->insert('catalog_product_categories', [
            'product_id' => $product,
            'category_id' => $category,
        ]);
    }
}
