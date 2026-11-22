<?php

namespace Iterators\Tests\Unit\Operations;

use Iterators\IteratorOperation;
use Iterators\Operations\MapOperation;
use PHPUnit\Framework\TestCase;

final class MapOperationTest extends TestCase
{
    public function testMapOperationIsInvokableAndLazy(): void
    {
        $calls = 0;
        $operation = new MapOperation();
        $result = $operation([10, 20], function (int $value) use (&$calls): int {
            $calls++;
            return $value / 10;
        });

        self::assertSame(0, $calls);
        self::assertSame([0 => 1, 1 => 2], iterator_to_array($result));
        self::assertSame(2, $calls);
        self::assertInstanceOf(IteratorOperation::class, $operation);
    }

    public function testMapSupportsMultipleArraysLikeArrayMap(): void
    {
        $items = ['first' => 1, 'second' => 2];
        $other = [10 => 10, 20 => 20, 30 => 30];
        $callback = static fn (?int $left, ?int $right): ?int => $left === null || $right === null
            ? null
            : $left + $right;

        self::assertSame(
            \array_map($callback, $items, $other),
            iterator_to_array((new MapOperation())($items, $callback, $other)),
        );
    }

    public function testMapSupportsMultipleArraysWithoutCallback(): void
    {
        self::assertSame(
            \array_map(null, ['a' => 1, 'b' => 2], ['c' => 3]),
            iterator_to_array((new MapOperation())(['a' => 1, 'b' => 2], null, ['c' => 3])),
        );
    }

    public function testMapSupportsMultipleArraysWithGeneratorSource(): void
    {
        $source = static function (): \Generator {
            yield 'first' => 1;
            yield 'second' => 2;
        };

        self::assertSame(
            [0 => 11, 1 => 22, 2 => null],
            iterator_to_array((new MapOperation())(
                $source(),
                static fn (?int $left, ?int $right): ?int => $left === null || $right === null
                    ? null
                    : $left + $right,
                [10, 20, 30],
            )),
        );
    }
}
