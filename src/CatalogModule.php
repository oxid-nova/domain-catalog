<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog;

use Doctrine\DBAL\Connection;
use OxidNova\Domain\Catalog\Api\V1\GetProduct;
use OxidNova\Domain\Catalog\Api\V1\ListCategories;
use OxidNova\Domain\Catalog\Api\V1\ListProducts;
use OxidNova\Domain\Catalog\Storage\DbalCatalog;
use OxidNova\Domain\Catalog\Storage\ProductParts;
use OxidNova\KernelContracts\Module;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The domain module "catalog" (tier 2): products and categories. The kernel creates the object; the
 * "composer.json" of this package names the class in "extra.oxid-nova.module".
 */
final class CatalogModule implements Module
{
    public function registerServices(ContainerBuilder $container): void
    {
        $connection = new Reference(Connection::class);
        $container->register(ProductParts::class, ProductParts::class)->setArguments([$connection]);
        $container->register(DbalCatalog::class, DbalCatalog::class)
            ->setArguments([$connection, new Reference(ProductParts::class)]);
        $container->setAlias(Catalog::class, DbalCatalog::class);
        foreach ($this->apiOperations() as $adapter) {
            $container->register($adapter, $adapter)->setArguments([new Reference(Catalog::class)]);
        }
    }

    public function apiOperations(): array
    {
        return [
            'getProduct' => GetProduct::class,
            'listProducts' => ListProducts::class,
            'listCategories' => ListCategories::class,
        ];
    }

    public function migrationPaths(): array
    {
        return [__NAMESPACE__ . '\\Schema' => __DIR__ . '/Schema'];
    }
}
