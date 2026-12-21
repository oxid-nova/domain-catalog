<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Storage;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use OxidNova\Domain\Catalog\Catalog;
use OxidNova\Domain\Catalog\Category;
use OxidNova\Domain\Catalog\ProductFilter;
use OxidNova\Domain\Catalog\ProductPosition;
use OxidNova\Domain\Catalog\Product;

/**
 * The catalog in the tables "catalog_*" of the runtime database. The SQL is valid on MySQL and on PostgreSQL.
 * Each method sends a number of statements that does not depend on the number of the rows.
 */
final readonly class DbalCatalog implements Catalog
{
    private const string TIME = 'Y-m-d H:i:s';

    public function __construct(private Connection $connection, private ProductParts $parts)
    {
    }

    public function product(string $sku): ?Product
    {
        $query = $this->connection->createQueryBuilder()
            ->select('p.*')
            ->from('catalog_products', 'p')
            ->where('p.sku = :sku')
            ->setParameter('sku', $sku);

        return $this->parts->products(self::rows($query))[0] ?? null;
    }

    public function products(ProductFilter $filter, ?ProductPosition $after, int $limit): array
    {
        $query = $this->connection->createQueryBuilder()
            ->select('p.*')
            ->from('catalog_products', 'p')
            ->orderBy('p.id')
            ->setMaxResults($limit);
        $this->filterByCategory($query, $filter->category);
        if ($filter->updatedSince === null) {
            $query->andWhere('p.id > :id')->setParameter('id', $after === null ? 0 : $after->id);

            return $this->parts->products(self::rows($query));
        }
        $query->orderBy('p.updated_at')->addOrderBy('p.id')
            ->andWhere('p.updated_at >= :since')
            ->setParameter('since', $filter->updatedSince->format(self::TIME));
        if ($after?->updatedAt !== null) {
            // The first condition gives the index its start: no engine takes it from the OR.
            $query->andWhere('p.updated_at >= :at')
                ->andWhere('(p.updated_at > :at OR (p.updated_at = :at AND p.id > :id))')
                ->setParameter('at', $after->updatedAt->format(self::TIME))
                ->setParameter('id', $after->id);
        }

        return $this->parts->products(self::rows($query));
    }

    public function categories(?int $afterId, int $limit): array
    {
        $rows = self::rows($this->connection->createQueryBuilder()
            ->select('c.id', 'c.category_key', 'c.parent_key', 'c.position')
            ->from('catalog_categories', 'c')
            ->where('c.id > :id')
            ->setParameter('id', $afterId ?? 0)
            ->orderBy('c.id')
            ->setMaxResults($limit));
        $ids = array_map(static fn (Row $row): int => $row->integer('id'), $rows);
        $texts = $this->parts->texts('catalog_category_texts', 'category_id', $ids);
        $names = ProductParts::localized($texts, 'category_id', 'name');

        return array_map(static fn (Row $row, int $id): Category => new Category(
            $id,
            $row->string('category_key'),
            $row->stringOrNull('parent_key'),
            $names[$id] ?? [],
            $row->integer('position'),
        ), $rows, $ids);
    }

    /**
     * @return list<Row>
     */
    private static function rows(QueryBuilder $query): array
    {
        $rows = array_values($query->fetchAllAssociative());

        return array_map(static fn (array $values): Row => new Row($values), $rows);
    }

    private function filterByCategory(QueryBuilder $query, ?string $category): void
    {
        if ($category === null) {
            return;
        }
        $query->innerJoin('p', 'catalog_product_categories', 'pc', 'pc.product_id = p.id')
            ->innerJoin('pc', 'catalog_categories', 'c', 'c.id = pc.category_id AND c.category_key = :category')
            ->setParameter('category', $category);
    }
}
