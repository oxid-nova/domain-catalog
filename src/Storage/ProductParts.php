<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Storage;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use OxidNova\Domain\Catalog\Product;
use OxidNova\Domain\Catalog\ProductDetails;

/**
 * Makes products from rows of "catalog_products" and from the rows of the tables that hold the parts of a
 * product: one statement for each table, for all products of the call.
 */
final readonly class ProductParts
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param list<Row> $rows rows of "catalog_products"
     *
     * @return list<Product> in the order of the rows
     */
    public function products(array $rows): array
    {
        $ids = array_map(static fn (Row $row): int => $row->integer('id'), $rows);
        $texts = $this->texts('catalog_product_texts', 'product_id', $ids);
        $names = self::localized($texts, 'product_id', 'name');
        $descriptions = self::localized($texts, 'product_id', 'description');
        $categories = $this->categories($ids);
        $attributes = $this->attributes($ids);
        $media = $this->media($ids);

        return array_map(static fn (Row $row, int $id): Product => new Product(
            $id,
            $row->string('sku'),
            $row->stringOrNull('parent_sku'),
            $row->flag('active'),
            new DateTimeImmutable($row->string('updated_at'), new DateTimeZone('UTC')),
            self::details($row, $attributes[$id] ?? [], $media[$id] ?? []),
            $names[$id] ?? [],
            $descriptions[$id] ?? [],
            $categories[$id] ?? [],
        ), $rows, $ids);
    }

    /**
     * @param array<string, mixed> $attributes
     * @param list<array{url: string, position: int}> $media
     */
    private static function details(Row $row, array $attributes, array $media): ProductDetails
    {
        return new ProductDetails(
            $row->stringOrNull('ean'),
            $row->integerOrNull('weight_g'),
            $row->stringOrNull('tax_class'),
            $attributes,
            $media,
        );
    }

    /**
     * The rows of a table with localized texts, for products or for categories: one statement.
     *
     * @param list<int> $ids
     *
     * @return list<Row>
     */
    public function texts(string $table, string $owner, array $ids): array
    {
        return $this->rows($table, $owner, 'language', $ids);
    }

    /**
     * @param list<Row> $texts
     *
     * @return array<int, array<string, string>> ID of the owner => language => the text of the column
     */
    public static function localized(array $texts, string $owner, string $column): array
    {
        $localized = [];
        foreach ($texts as $row) {
            $text = $row->stringOrNull($column);
            if ($text !== null) {
                $localized[$row->integer($owner)][$row->string('language')] = $text;
            }
        }

        return $localized;
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, list<string>> ID of the product => the keys of its categories
     */
    private function categories(array $ids): array
    {
        $query = $this->connection->createQueryBuilder()
            ->select('pc.product_id', 'c.category_key')
            ->from('catalog_product_categories', 'pc')
            ->innerJoin('pc', 'catalog_categories', 'c', 'c.id = pc.category_id')
            ->where('pc.product_id IN (:ids)')
            ->orderBy('c.category_key');
        $categories = [];
        foreach ($this->fetch($query, $ids) as $row) {
            $categories[$row->integer('product_id')][] = $row->string('category_key');
        }

        return $categories;
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, array<string, mixed>> ID of the product => attribute name => value
     */
    private function attributes(array $ids): array
    {
        $attributes = [];
        foreach ($this->rows('catalog_product_attributes', 'product_id', 'name', $ids) as $row) {
            $value = json_decode($row->string('value'), true, 512, JSON_THROW_ON_ERROR);
            $attributes[$row->integer('product_id')][$row->string('name')] = $value;
        }

        return $attributes;
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, list<array{url: string, position: int}>> ID of the product => its media
     */
    private function media(array $ids): array
    {
        $media = [];
        foreach ($this->rows('catalog_product_media', 'product_id', 'position', $ids) as $row) {
            $item = ['url' => $row->string('url'), 'position' => $row->integer('position')];
            $media[$row->integer('product_id')][] = $item;
        }

        return $media;
    }

    /**
     * @param list<int> $ids
     *
     * @return list<Row> the rows of the table for the owners, in the given order
     */
    private function rows(string $table, string $owner, string $order, array $ids): array
    {
        $query = $this->connection->createQueryBuilder()
            ->select('t.*')
            ->from($table, 't')
            ->where('t.' . $owner . ' IN (:ids)')
            ->orderBy('t.' . $order);

        return $this->fetch($query, $ids);
    }

    /**
     * @param list<int> $ids the value of the parameter "ids" of the query
     *
     * @return list<Row>
     */
    private function fetch(QueryBuilder $query, array $ids): array
    {
        // An empty list is not valid SQL, and no statement is needed for it.
        if ($ids === []) {
            return [];
        }
        $query->setParameter('ids', $ids, ArrayParameterType::INTEGER);

        $rows = array_values($query->fetchAllAssociative());

        return array_map(static fn (array $values): Row => new Row($values), $rows);
    }
}
