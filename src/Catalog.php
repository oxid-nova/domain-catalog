<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog;

/**
 * The module interface of the catalog (architecture document, section 7.2). Another module and the API
 * adapters of this module read the catalog only through it; no other code reads the tables "catalog_*".
 *
 * @api Other domain modules call the interface.
 */
interface Catalog
{
    public function product(string $sku): ?Product;

    /**
     * Without a filter by update time the order is the order in which the products were created. With that
     * filter it is the update time, then the creation.
     *
     * @param ProductPosition|null $after the last product that the caller has; null for the first products
     *
     * @return list<Product> at most $limit products
     */
    public function products(ProductFilter $filter, ?ProductPosition $after, int $limit): array;

    /**
     * @param int|null $afterId the ID of the last category that the caller has; null for the first ones
     *
     * @return list<Category> at most $limit categories, in the order in which they were created
     */
    public function categories(?int $afterId, int $limit): array;
}
