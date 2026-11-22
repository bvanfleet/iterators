<?php

namespace Iterators\Tests\Unit\Operations;

use Iterators\Operations\FilterOperation;
use PHPUnit\Framework\TestCase;

final class FilterOperationTest extends TestCase
{
    public function testInvalidCallbackThrowsTypeError(): void
    {
        $this->expectException(\TypeError::class);

        iterator_to_array((new FilterOperation())([1], 'not_a_real_callback'));
    }

    public function testUnrecognizedModeUsesValueFilteringLikeArrayFilter(): void
    {
        $items = ['first' => 0, 'second' => 2];
        $callback = static fn (int $value): bool => $value > 0;

        self::assertSame(
            \array_filter($items, $callback, 99),
            iterator_to_array((new FilterOperation())($items, $callback, 99)),
        );
    }

    public function testNumericStringModeIsCoercedLikeArrayFilter(): void
    {
        $items = ['first' => 1, 'second' => 2];
        $callback = static fn (mixed ...$arguments): bool => count($arguments) === 2;

        self::assertSame(
            $items,
            iterator_to_array((new FilterOperation())($items, $callback, '1')),
        );
    }

    public function testNonNumericStringModeThrowsTypeError(): void
    {
        $this->expectException(\TypeError::class);

        iterator_to_array((new FilterOperation())([1], null, 'invalid'));
    }
}
