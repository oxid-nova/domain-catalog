<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Tests\Integration\Api;

use OxidNova\Domain\Catalog\Tests\Support\CatalogApi;
use OxidNova\Domain\Catalog\Tests\Support\CatalogDatabase;
use OxidNova\Domain\Catalog\Tests\Support\Seed;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * GET /v1/products/{sku} of the public contract (operation "getProduct", sprint 10, story C-4).
 */
final class GetProductTest extends TestCase
{
    public function testProductHasEachFieldOfTheContract(): void
    {
        $connection = CatalogDatabase::migrated();
        $seed = new Seed($connection);
        $id = $seed->product('SHOE-42', [
            'parent_sku' => 'SHOE',
            'ean' => '4006381333931',
            'weight_g' => 850,
            'tax_class' => 'standard',
            'updated_at' => '2026-12-20 08:30:00',
        ]);
        $seed->text($id, 'de', 'Schuh', 'Ein Schuh.');
        $seed->attribute($id, 'size', 42);
        $seed->attribute($id, 'colors', ['black', 'white']);
        $seed->media($id, 2, 'https://media.example/shoe-side.jpg');
        $seed->media($id, 1, 'https://media.example/shoe.jpg');
        $seed->assign($id, $seed->category('shoes'));
        $seed->assign($id, $seed->category('sale'));

        $result = CatalogApi::on($connection)->call('getProduct', [], ['sku' => 'SHOE-42']);

        self::assertSame(200, $result->status);
        self::assertEquals([
            'sku' => 'SHOE-42',
            'parent_sku' => 'SHOE',
            'active' => true,
            'name' => (object) ['de' => 'Schuh', 'en' => 'Product SHOE-42'],
            'description' => (object) ['de' => 'Ein Schuh.'],
            'categories' => ['sale', 'shoes'],
            'attributes' => (object) ['colors' => ['black', 'white'], 'size' => 42],
            'media' => [
                ['url' => 'https://media.example/shoe.jpg', 'position' => 1],
                ['url' => 'https://media.example/shoe-side.jpg', 'position' => 2],
            ],
            'ean' => '4006381333931',
            'weight_g' => 850,
            'tax_class' => 'standard',
            'updated_at' => '2026-12-20T08:30:00+00:00',
        ], $result->body);
    }

    /**
     * The contract gives a type to each optional field and does not permit null for it: a value that the
     * product does not have is left out, also a description without a text (a localized text has one
     * language or more). An empty JSON object stays an object.
     */
    public function testProductWithoutOptionalValuesLeavesThemOut(): void
    {
        $connection = CatalogDatabase::migrated();
        (new Seed($connection))->product('PLAIN-1', ['active' => 0]);

        $result = CatalogApi::on($connection)->call('getProduct', [], ['sku' => 'PLAIN-1']);

        self::assertEquals([
            'sku' => 'PLAIN-1',
            'parent_sku' => null,
            'active' => false,
            'name' => (object) ['en' => 'Product PLAIN-1'],
            'categories' => [],
            'attributes' => new stdClass(),
            'media' => [],
            'updated_at' => '2026-12-01T10:00:00+00:00',
        ], $result->body);
        self::assertSame('{}', json_encode($result->body['attributes']));
    }

    public function testUnknownSkuIsNotFound(): void
    {
        $connection = CatalogDatabase::migrated();
        (new Seed($connection))->product('A-1');

        self::assertSame(404, CatalogApi::on($connection)->call('getProduct', [], ['sku' => 'A-2'])->status);
    }

    public function testOneProductNeedsAConstantNumberOfStatements(): void
    {
        $connection = CatalogDatabase::migrated();
        $seed = new Seed($connection);
        $id = $seed->product('A-1');
        foreach (['a', 'b', 'c'] as $key) {
            $seed->assign($id, $seed->category($key));
            $seed->attribute($id, $key, $key);
        }
        $api = CatalogApi::on($connection);
        CatalogDatabase::takeStatements();

        $api->call('getProduct', [], ['sku' => 'A-1']);

        $statements = CatalogDatabase::takeStatements();
        self::assertCount(5, $statements, implode("\n", $statements));
    }
}
