<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The name and the description of a product, one row for each language (BCP 47).
 */
final class Version20261221100004 extends Migration
{
    public function getDescription(): string
    {
        return 'Table catalog_product_texts';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('catalog_product_texts');
        $table->addColumn('product_id', 'bigint');
        $table->addColumn('language', 'string', ['length' => 35]);
        $table->addColumn('name', 'string', ['length' => 255]);
        $table->addColumn('description', 'text', ['notnull' => false]);
        $table->setPrimaryKey(['product_id', 'language']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('catalog_product_texts');
    }
}
