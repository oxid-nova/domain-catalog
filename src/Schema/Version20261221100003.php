<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The products of the catalog. The business key is "sku"; a variant names its parent product in "parent_sku".
 */
final class Version20261221100003 extends Migration
{
    public function getDescription(): string
    {
        return 'Table catalog_products';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('catalog_products');
        $table->addColumn('id', 'bigint', ['autoincrement' => true]);
        $table->addColumn('sku', 'string', ['length' => 64]);
        $table->addColumn('parent_sku', 'string', ['length' => 64, 'notnull' => false]);
        $table->addColumn('active', 'boolean');
        $table->addColumn('ean', 'string', ['length' => 32, 'notnull' => false]);
        $table->addColumn('weight_g', 'integer', ['notnull' => false]);
        $table->addColumn('tax_class', 'string', ['length' => 64, 'notnull' => false]);
        $table->addColumn('updated_at', 'datetime_immutable');
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['sku'], 'catalog_products_sku');
        // The list of the products that changed since a time, oldest change first.
        $table->addIndex(['updated_at', 'id'], 'catalog_products_changed');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('catalog_products');
    }
}
