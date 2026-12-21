<?php

declare(strict_types=1);

namespace OxidNova\Domain\Catalog\Tests\Support;

use OxidNova\KernelContracts\Api\ApiResult;
use PHPUnit\Framework\Assert;

/**
 * One page of a list operation: the items and the cursor of the next page.
 */
final readonly class Page
{
    /**
     * @param list<array<string, mixed>> $items
     */
    private function __construct(public array $items, public ?string $next)
    {
    }

    public static function of(ApiResult $result): self
    {
        Assert::assertSame(200, $result->status, (string) $result->detail);
        $items = $result->body['data'] ?? null;
        $next = $result->body['next_cursor'] ?? null;
        Assert::assertIsList($items);
        Assert::assertTrue($next === null || is_string($next));
        Assert::assertContainsOnlyArray($items);

        return new self(array_map(self::item(...), $items), $next);
    }

    /**
     * @return list<string> the text of the member in each item
     */
    public function column(string $member): array
    {
        return array_map(static function (array $item) use ($member): string {
            $value = $item[$member] ?? null;
            Assert::assertIsString($value);

            return $value;
        }, $this->items);
    }

    /**
     * @param array<array-key, mixed> $item
     *
     * @return array<string, mixed>
     */
    private static function item(array $item): array
    {
        $members = [];
        foreach ($item as $name => $value) {
            $members[(string) $name] = $value;
        }

        return $members;
    }
}
