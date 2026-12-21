<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The name of a category, one row for each language (BCP 47).
 */
final class Version20261221100002 extends Migration
{
    public function getDescription(): string
    {
        return 'Table catalog_category_texts';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('catalog_category_texts');
        $table->addColumn('category_id', 'bigint');
        $table->addColumn('language', 'string', ['length' => 35]);
        $table->addColumn('name', 'string', ['length' => 255]);
        $table->setPrimaryKey(['category_id', 'language']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('catalog_category_texts');
    }
}
