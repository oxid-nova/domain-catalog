<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Api\V1;

use DateTimeInterface;
use OxidNova\Domain\Catalog\Product;

/**
 * A product in the form of version 1 of the public contract (schema "Product" of the OpenAPI file).
 */
final class ProductView
{
    /**
     * The contract permits null only for "parent_sku": an optional value that the product does not have is
     * left out. A JSON object that can be empty is a PHP object, because an empty PHP array is a JSON list.
     *
     * @return array<string, mixed>
     */
    public static function from(Product $product): array
    {
        $optional = [
            'description' => $product->description === [] ? null : (object) $product->description,
            'ean' => $product->details->ean,
            'weight_g' => $product->details->weightInGrams,
            'tax_class' => $product->details->taxClass,
        ];

        return [
            'sku' => $product->sku,
            'parent_sku' => $product->parentSku,
            'active' => $product->active,
            'name' => (object) $product->name,
            'categories' => $product->categories,
            'attributes' => (object) $product->details->attributes,
            'media' => $product->details->media,
            ...array_filter($optional, static fn (object|int|string|null $value): bool => $value !== null),
            'updated_at' => $product->updatedAt->format(DateTimeInterface::ATOM),
        ];
    }
}
