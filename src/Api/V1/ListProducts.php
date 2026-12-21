<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Api\V1;

use DateTimeImmutable;
use DateTimeZone;
use OxidNova\Domain\Catalog\Catalog;
use OxidNova\Domain\Catalog\ProductFilter;
use OxidNova\Domain\Catalog\ProductPosition;
use OxidNova\KernelContracts\Api\ApiOperation;
use OxidNova\KernelContracts\Api\ApiRequest;
use OxidNova\KernelContracts\Api\ApiResult;

/**
 * GET /v1/products of the public contract (operation "listProducts"): cursor pagination, filter by update
 * time or category.
 */
final readonly class ListProducts implements ApiOperation
{
    /** ISO 8601 with a time zone, as the contract says for each time. */
    private const string TIME = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:\d{2})$/';

    public function __construct(private Catalog $catalog)
    {
    }

    public function handle(ApiRequest $request): ApiResult
    {
        try {
            $limit = Limit::from($request);
            $filter = new ProductFilter(self::updatedSince($request), $request->query('category'));
            $after = Cursor::product($request->query('cursor'), $filter->updatedSince !== null);
        } catch (InvalidRequest $invalid) {
            return ApiResult::badRequest($invalid->getMessage());
        }
        // One product more than the page: it shows that a next page exists.
        $products = $this->catalog->products($filter, $after, $limit + 1);
        $page = array_slice($products, 0, $limit);
        $last = count($products) > $limit ? ProductPosition::ofProduct($page[$limit - 1], $filter) : null;
        $next = $last === null ? null : Cursor::ofProduct($last);

        return ApiResult::found(['data' => array_map(ProductView::from(...), $page), 'next_cursor' => $next]);
    }

    private static function updatedSince(ApiRequest $request): ?DateTimeImmutable
    {
        $time = $request->query('updated_since');
        if ($time === null) {
            return null;
        }
        if (preg_match(self::TIME, $time) !== 1) {
            throw InvalidRequest::parameter('updated_since', 'use ISO 8601 with a time zone.');
        }

        return (new DateTimeImmutable($time))->setTimezone(new DateTimeZone('UTC'));
    }
}
