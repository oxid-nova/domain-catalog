<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog;

/**
 * A category of the catalog. The business key is the key; a category below another one names its parent.
 *
 * @api Other domain modules read the object.
 */
final readonly class Category
{
    /**
     * @param array<string, string> $name language (BCP 47) => text
     */
    public function __construct(
        public int $id,
        public string $key,
        public ?string $parentKey,
        public array $name,
        public int $position,
    ) {
    }
}
