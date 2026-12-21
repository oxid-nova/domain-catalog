<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Tests\Integration\Api;

use Doctrine\DBAL\Connection;
use OxidNova\Domain\Catalog\Tests\Support\CatalogApi;
use OxidNova\Domain\Catalog\Tests\Support\CatalogDatabase;
use OxidNova\Domain\Catalog\Tests\Support\Seed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * GET /v1/products of the public contract (operation "listProducts", sprint 10, story C-5).
 */
final class ListProductsTest extends TestCase
{
    public function testPagesGiveEachProductOneTimeInAStableOrder(): void
    {
        $connection = self::catalogWith(7);
        $api = CatalogApi::on($connection);

        [$skus, $pages] = self::allPages($api, ['limit' => '3']);

        self::assertSame(['P-1', 'P-2', 'P-3', 'P-4', 'P-5', 'P-6', 'P-7'], $skus);
        self::assertSame(3, $pages);
    }

    public function testLastPageHasNoNextCursor(): void
    {
        $api = CatalogApi::on(self::catalogWith(3));

        $exact = $api->page('listProducts', ['limit' => '3']);
        $empty = CatalogApi::on(CatalogDatabase::migrated())->call('listProducts')->body;

        self::assertCount(3, $exact->items);
        self::assertNull($exact->next);
        self::assertSame(['data' => [], 'next_cursor' => null], $empty);
    }

    /**
     * The order is the order in which the products were created. A change of a product between two pages
     * does not move it: no product comes two times, and none is left out.
     */
    public function testChangeOfAProductBetweenTwoPagesMovesNoProduct(): void
    {
        $connection = self::catalogWith(6);
        $api = CatalogApi::on($connection);
        $first = $api->page('listProducts', ['limit' => '3']);

        $connection->update('catalog_products', ['updated_at' => '2026-12-21 09:00:00'], ['sku' => 'P-2']);
        $connection->update('catalog_products', ['updated_at' => '2026-12-21 09:00:00'], ['sku' => 'P-5']);
        (new Seed($connection))->product('P-NEW');
        [$rest] = self::allPages($api, ['limit' => '3', 'cursor' => (string) $first->next]);

        self::assertSame(['P-1', 'P-2', 'P-3'], $first->column('sku'));
        self::assertSame(['P-4', 'P-5', 'P-6', 'P-NEW'], $rest);
    }

    public function testFilterByCategoryGivesTheProductsOfThatCategory(): void
    {
        $connection = self::catalogWith(5);
        $seed = new Seed($connection);
        $shoes = $seed->category('shoes');
        $seed->category('empty');
        foreach ([1, 3, 5] as $product) {
            $seed->assign($product, $shoes);
        }
        $api = CatalogApi::on($connection);

        [$skus] = self::allPages($api, ['limit' => '2', 'category' => 'shoes']);

        self::assertSame(['P-1', 'P-3', 'P-5'], $skus);
        self::assertSame([], $api->page('listProducts', ['category' => 'empty'])->items);
        self::assertSame([], $api->page('listProducts', ['category' => 'no-such-category'])->items);
    }

    /**
     * The filter by update time is for a client that takes the changes: the order is the update time, then
     * the creation. A product that changes again while the client reads comes again later, as a new change.
     */
    public function testFilterByUpdateTimeGivesTheChangedProductsOldestChangeFirst(): void
    {
        $connection = self::catalogWith(5);
        $connection->update('catalog_products', ['updated_at' => '2026-12-10 12:00:00'], ['sku' => 'P-4']);
        $connection->update('catalog_products', ['updated_at' => '2026-12-05 12:00:00'], ['sku' => 'P-2']);
        $connection->update('catalog_products', ['updated_at' => '2026-12-05 12:00:00'], ['sku' => 'P-1']);
        $api = CatalogApi::on($connection);

        [$skus] = self::allPages($api, ['limit' => '2', 'updated_since' => '2026-12-05T13:00:00+01:00']);
        [$none] = self::allPages($api, ['updated_since' => '2026-12-10T12:00:01Z']);

        self::assertSame(['P-1', 'P-2', 'P-4'], $skus);
        self::assertSame([], $none);
    }

    public function testBothFiltersTogether(): void
    {
        $connection = self::catalogWith(4);
        $seed = new Seed($connection);
        $shoes = $seed->category('shoes');
        $seed->assign(1, $shoes);
        $seed->assign(2, $shoes);
        $connection->update('catalog_products', ['updated_at' => '2026-12-10 12:00:00'], ['sku' => 'P-2']);
        $connection->update('catalog_products', ['updated_at' => '2026-12-10 12:00:00'], ['sku' => 'P-3']);

        $query = ['category' => 'shoes', 'updated_since' => '2026-12-10T00:00:00Z'];
        [$skus] = self::allPages(CatalogApi::on($connection), $query);

        self::assertSame(['P-2'], $skus);
    }

    /**
     * @param array<string, string> $query
     */
    #[DataProvider('requestsThatAreNotValid')]
    public function testRequestThatIsNotValidIsRefusedWithItsCause(array $query, string $cause): void
    {
        $result = CatalogApi::on(self::catalogWith(1))->call('listProducts', $query);

        self::assertSame(400, $result->status);
        self::assertStringContainsString($cause, (string) $result->detail);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function requestsThatAreNotValid(): iterable
    {
        yield 'limit of zero' => [['limit' => '0'], 'limit'];
        yield 'limit above the maximum' => [['limit' => '501'], 'limit'];
        yield 'limit that is no number' => [['limit' => 'many'], 'limit'];
        yield 'cursor that the platform did not give' => [['cursor' => 'abc'], 'cursor'];
        yield 'time without a zone' => [['updated_since' => '2026-12-05 12:00:00'], 'updated_since'];
        yield 'month that does not exist' => [['updated_since' => '2026-13-01T00:00:00Z'], 'updated_since'];
        yield 'day that does not exist' => [['updated_since' => '2026-02-31T00:00:00Z'], 'updated_since'];
        yield 'hour that does not exist' => [['updated_since' => '2026-02-01T25:00:00Z'], 'updated_since'];
        $filtered = ['cursor' => 'eyJpZCI6M30', 'updated_since' => '2026-12-05T12:00:00Z'];
        yield 'cursor of a list without the filter by update time' => [$filtered, 'cursor'];
    }

    public function testDefaultPageHas100Products(): void
    {
        $page = CatalogApi::on(self::catalogWith(101))->page('listProducts');

        self::assertCount(100, $page->items);
        self::assertNotNull($page->next);
    }

    /**
     * Performance budget: the number of statements of a page does not grow with the page (no N+1).
     */
    public function testPageNeedsAConstantNumberOfStatements(): void
    {
        $connection = self::catalogWith(30);
        $seed = new Seed($connection);
        $category = $seed->category('all');
        for ($product = 1; $product <= 30; $product++) {
            $seed->assign($product, $category);
            $seed->attribute($product, 'size', $product);
        }
        $api = CatalogApi::on($connection);
        CatalogDatabase::takeStatements();

        $api->call('listProducts', ['limit' => '2']);
        $small = CatalogDatabase::takeStatements();
        $api->call('listProducts', ['limit' => '25']);
        $large = CatalogDatabase::takeStatements();

        self::assertCount(5, $small, implode("\n", $small));
        self::assertCount(5, $large, implode("\n", $large));
    }

    /**
     * @return Connection a catalog with the products P-1 to P-<number>, created in that order
     */
    private static function catalogWith(int $number): Connection
    {
        $connection = CatalogDatabase::migrated();
        $seed = new Seed($connection);
        for ($product = 1; $product <= $number; $product++) {
            $seed->product('P-' . $product);
        }

        return $connection;
    }

    /**
     * @param array<string, string> $query
     *
     * @return array{list<string>, int} the SKU of each product of all pages, and the number of pages
     */
    private static function allPages(CatalogApi $api, array $query): array
    {
        $skus = [];
        $pages = 0;
        do {
            $page = $api->page('listProducts', $query);
            $skus = [...$skus, ...$page->column('sku')];
            $query['cursor'] = (string) $page->next;
            $pages++;
        } while ($page->next !== null && $pages < 50);

        return [$skus, $pages];
    }
}
