<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The attributes of a product, one row for each attribute. The value is JSON.
 */
final class Version20261221100005 extends Migration
{
    public function getDescription(): string
    {
        return 'Table catalog_product_attributes';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('catalog_product_attributes');
        $table->addColumn('product_id', 'bigint');
        $table->addColumn('name', 'string', ['length' => 128]);
        $table->addColumn('value', 'text');
        $table->setPrimaryKey(['product_id', 'name']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('catalog_product_attributes');
    }
}
