<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The media of a product, in the order of "position".
 */
final class Version20261221100006 extends Migration
{
    public function getDescription(): string
    {
        return 'Table catalog_product_media';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('catalog_product_media');
        $table->addColumn('product_id', 'bigint');
        $table->addColumn('position', 'integer');
        $table->addColumn('url', 'string', ['length' => 2048]);
        $table->setPrimaryKey(['product_id', 'position']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('catalog_product_media');
    }
}
