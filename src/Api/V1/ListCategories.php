<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Api\V1;

use OxidNova\Domain\Catalog\Catalog;
use OxidNova\Domain\Catalog\Category;
use OxidNova\KernelContracts\Api\ApiOperation;
use OxidNova\KernelContracts\Api\ApiRequest;
use OxidNova\KernelContracts\Api\ApiResult;

/**
 * GET /v1/categories of the public contract (operation "listCategories"): cursor pagination.
 */
final readonly class ListCategories implements ApiOperation
{
    public function __construct(private Catalog $catalog)
    {
    }

    public function handle(ApiRequest $request): ApiResult
    {
        try {
            $limit = Limit::from($request);
            $after = Cursor::categoryId($request->query('cursor'));
        } catch (InvalidRequest $invalid) {
            return ApiResult::badRequest($invalid->getMessage());
        }
        $categories = $this->catalog->categories($after, $limit + 1);
        $page = array_slice($categories, 0, $limit);
        $next = count($categories) > $limit ? Cursor::ofCategory($page[$limit - 1]->id) : null;

        return ApiResult::found(['data' => array_map(self::view(...), $page), 'next_cursor' => $next]);
    }

    /**
     * @return array<string, mixed> the category in the form of the schema "Category" of the OpenAPI file
     */
    private static function view(Category $category): array
    {
        return [
            'key' => $category->key,
            'parent_key' => $category->parentKey,
            'name' => (object) $category->name,
            'position' => $category->position,
        ];
    }
}
