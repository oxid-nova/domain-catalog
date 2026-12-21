<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Api\V1;

use OxidNova\Domain\Catalog\Catalog;
use OxidNova\KernelContracts\Api\ApiOperation;
use OxidNova\KernelContracts\Api\ApiRequest;
use OxidNova\KernelContracts\Api\ApiResult;

/**
 * GET /v1/products/{sku} of the public contract (operation "getProduct").
 */
final readonly class GetProduct implements ApiOperation
{
    public function __construct(private Catalog $catalog)
    {
    }

    public function handle(ApiRequest $request): ApiResult
    {
        $product = $this->catalog->product($request->path('sku'));

        return $product === null ? ApiResult::notFound() : ApiResult::found(ProductView::from($product));
    }
}
