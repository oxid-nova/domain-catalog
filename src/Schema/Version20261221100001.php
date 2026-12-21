<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The categories of the catalog. The business key is "category_key"; "parent_key" names the category above.
 */
final class Version20261221100001 extends Migration
{
    public function getDescription(): string
    {
        return 'Table catalog_categories';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('catalog_categories');
        $table->addColumn('id', 'bigint', ['autoincrement' => true]);
        $table->addColumn('category_key', 'string', ['length' => 128]);
        $table->addColumn('parent_key', 'string', ['length' => 128, 'notnull' => false]);
        $table->addColumn('position', 'integer', ['default' => 0]);
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['category_key'], 'catalog_categories_key');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('catalog_categories');
    }
}
