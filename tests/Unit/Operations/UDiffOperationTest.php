<?php

namespace Iterators\Tests\Unit\Operations;

use Iterators\LazyIterator;
use PHPUnit\Framework\TestCase;

final class UDiffOperationTest extends TestCase
{
    public function testUDiffMatchesNativeArrayFunction(): void
    {
        $items = ['first' => 'Apple', 'second' => 'banana', 'third' => 'Cherry'];
        $other = ['apple', 'CHERRY'];
        $comparator = static fn (string $left, string $right): int => strcasecmp($left, $right);

        self::assertSame(
            \array_udiff($items, $other, $comparator),
            LazyIterator::from($items)->udiff($other, $comparator)->toArray(),
        );
    }

    public function testUDiffChecksEveryComparisonArrayAndStreamsGeneratorSource(): void
    {
        $source = static function (): \Generator {
            yield 'keep' => 'pear';
            yield 'remove-first' => 'apple';
            yield 'remove-second' => 'banana';
        };
        $comparator = static fn (string $left, string $right): int => strcmp($left, $right);

        self::assertSame(
            ['keep' => 'pear'],
            LazyIterator::from($source())->udiff(['apple'], ['banana'], $comparator)->toArray(),
        );
    }

    public function testUDiffSupportsNamedComparatorArgument(): void
    {
        $comparator = static fn (int $left, int $right): int => $left <=> $right;

        self::assertSame(
            [1 => 2],
            LazyIterator::from([0 => 1, 1 => 2])
                ->udiff([1], value_compare_func: $comparator)
                ->toArray(),
        );
    }

    public function testUDiffAllowsNoComparisonArrays(): void
    {
        $comparator = static fn (int $left, int $right): int => $left <=> $right;

        self::assertSame(
            [4, 2],
            LazyIterator::from([4, 2])->udiff($comparator)->toArray(),
        );
    }
}
