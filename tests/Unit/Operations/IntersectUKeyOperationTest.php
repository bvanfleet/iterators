<?php

namespace Iterators\Tests\Unit\Operations;

use Iterators\LazyIterator;
use PHPUnit\Framework\TestCase;

final class IntersectUKeyOperationTest extends TestCase
{
    public function testIntersectUKeyMatchesNativeArrayFunction(): void
    {
        $items = ['Alpha' => 1, 'Beta' => 2, 'Gamma' => 3];
        $other = ['alpha' => 10, 'GAMMA' => 30];
        $comparator = static fn (string $left, string $right): int => strcasecmp($left, $right);

        self::assertSame(
            \array_intersect_ukey($items, $other, $comparator),
            LazyIterator::from($items)->intersect_ukey($other, $comparator)->toArray(),
        );
    }

    public function testIntersectUKeyChecksEveryArrayAndPreservesGeneratorSourceKeys(): void
    {
        $source = static function (): \Generator {
            yield 'Alpha' => 1;
            yield 'Beta' => 2;
            yield 'Gamma' => 3;
        };
        $comparator = static fn (string $left, string $right): int => strcasecmp($left, $right);

        self::assertSame(
            ['Alpha' => 1],
            LazyIterator::from($source())->intersect_ukey(
                ['alpha' => 10, 'Beta' => 20],
                ['ALPHA' => 100],
                $comparator,
            )->toArray(),
        );
    }

    public function testIntersectUKeySupportsNamedComparatorArgument(): void
    {
        $comparator = static fn (int|string $left, int|string $right): int => strcasecmp(
            (string) $left,
            (string) $right,
        );

        self::assertSame(
            ['one' => 1],
            LazyIterator::from(['one' => 1, 'two' => 2])
                ->intersect_ukey(['ONE' => 10], key_compare_func: $comparator)
                ->toArray(),
        );
    }

    public function testIntersectUKeyAllowsNoComparisonArrays(): void
    {
        $comparator = static fn (int|string $left, int|string $right): int => $left <=> $right;

        self::assertSame(
            ['one' => 1, 'two' => 2],
            LazyIterator::from(['one' => 1, 'two' => 2])
                ->intersect_ukey($comparator)
                ->toArray(),
        );
    }
}
