<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Tests\Integration;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use OxidNova\Domain\Catalog\CatalogModule;
use OxidNova\Domain\Catalog\Tests\Support\CatalogDatabase;
use OxidNova\Domain\Catalog\Tests\Support\Seed;
use OxidNova\KernelContracts\Migration;
use PHPUnit\Framework\TestCase;

/**
 * The tables of the module (sprint 10, story C-3). The module owns them; each name starts with "catalog_".
 */
final class CatalogSchemaTest extends TestCase
{
    private const array TABLES = [
        'catalog_categories',
        'catalog_category_texts',
        'catalog_product_attributes',
        'catalog_product_categories',
        'catalog_product_media',
        'catalog_product_texts',
        'catalog_products',
    ];

    public function testMigrationsCreateTheTablesOfTheModule(): void
    {
        $connection = CatalogDatabase::migrated();

        $tables = array_filter(
            $connection->createSchemaManager()->listTableNames(),
            static fn (string $table): bool => str_starts_with($table, 'catalog_'),
        );
        sort($tables);
        self::assertSame(self::TABLES, $tables);
    }

    /**
     * A migration that fails on MySQL stays half applied: one table for each migration keeps that small.
     */
    public function testEachMigrationCreatesOneTable(): void
    {
        $directory = array_values((new CatalogModule())->migrationPaths())[0];
        $files = glob($directory . '/Version*.php');

        self::assertCount(count(self::TABLES), $files === false ? [] : $files);
        foreach ($files === false ? [] : $files as $file) {
            self::assertSame(1, substr_count((string) file_get_contents($file), '->createTable('), $file);
            $class = 'OxidNova\\Domain\\Catalog\\Schema\\' . basename($file, '.php');
            self::assertTrue(is_subclass_of($class, Migration::class), $class);
        }
    }

    public function testSkuIsTheBusinessKeyOfAProduct(): void
    {
        $seed = new Seed(CatalogDatabase::migrated());
        $seed->product('A-1');

        $this->expectException(UniqueConstraintViolationException::class);

        $seed->product('A-1');
    }

    public function testKeyIsTheBusinessKeyOfACategory(): void
    {
        $seed = new Seed(CatalogDatabase::migrated());
        $seed->category('shoes');

        $this->expectException(UniqueConstraintViolationException::class);

        $seed->category('shoes');
    }
}
