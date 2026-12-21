<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Tests\Integration\Api;

use OxidNova\Domain\Catalog\Tests\Support\CatalogApi;
use OxidNova\Domain\Catalog\Tests\Support\CatalogDatabase;
use OxidNova\Domain\Catalog\Tests\Support\Seed;
use PHPUnit\Framework\TestCase;

/**
 * GET /v1/categories of the public contract (operation "listCategories", sprint 10, story C-4).
 */
final class ListCategoriesTest extends TestCase
{
    public function testCategoryHasEachFieldOfTheContract(): void
    {
        $connection = CatalogDatabase::migrated();
        $seed = new Seed($connection);
        $seed->category('shoes');
        $id = $seed->category('sneakers', 'shoes', 3);
        $german = ['category_id' => $id, 'language' => 'de', 'name' => 'Turnschuhe'];
        $connection->insert('catalog_category_texts', $german);

        $result = CatalogApi::on($connection)->call('listCategories');

        self::assertSame(200, $result->status);
        self::assertEquals([
            'data' => [
                [
                    'key' => 'shoes',
                    'parent_key' => null,
                    'name' => (object) ['en' => 'Category shoes'],
                    'position' => 0,
                ],
                [
                    'key' => 'sneakers',
                    'parent_key' => 'shoes',
                    'name' => (object) ['de' => 'Turnschuhe', 'en' => 'Category sneakers'],
                    'position' => 3,
                ],
            ],
            'next_cursor' => null,
        ], $result->body);
    }

    public function testPagesGiveEachCategoryOneTime(): void
    {
        $connection = CatalogDatabase::migrated();
        $seed = new Seed($connection);
        foreach (['a', 'b', 'c', 'd', 'e'] as $key) {
            $seed->category($key);
        }
        $api = CatalogApi::on($connection);
        CatalogDatabase::takeStatements();

        $first = $api->page('listCategories', ['limit' => '2']);
        $statements = CatalogDatabase::takeStatements();
        $second = $api->page('listCategories', ['limit' => '2', 'cursor' => (string) $first->next]);
        $third = $api->page('listCategories', ['limit' => '2', 'cursor' => (string) $second->next]);

        self::assertSame(['a', 'b'], $first->column('key'));
        self::assertSame(['c', 'd'], $second->column('key'));
        self::assertSame(['e'], $third->column('key'));
        self::assertNull($third->next);
        self::assertCount(2, $statements, implode("\n", $statements));
    }

    public function testRequestThatIsNotValidIsRefused(): void
    {
        $api = CatalogApi::on(CatalogDatabase::migrated());

        self::assertSame(400, $api->call('listCategories', ['limit' => '0'])->status);
        self::assertSame(400, $api->call('listCategories', ['cursor' => '???'])->status);
    }
}
