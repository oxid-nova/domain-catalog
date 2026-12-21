<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The categories of a product.
 */
final class Version20261221100007 extends Migration
{
    public function getDescription(): string
    {
        return 'Table catalog_product_categories';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('catalog_product_categories');
        $table->addColumn('product_id', 'bigint');
        $table->addColumn('category_id', 'bigint');
        $table->setPrimaryKey(['product_id', 'category_id']);
        // The products of a category, in the order of the product list.
        $table->addIndex(['category_id', 'product_id'], 'catalog_product_categories_category');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('catalog_product_categories');
    }
}
