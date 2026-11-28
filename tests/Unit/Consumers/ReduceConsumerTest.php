<?php

namespace Iterators\Tests\Unit\Consumers;

use Iterators\Consumers\ReduceConsumer;
use Iterators\LazyIterator;
use PHPUnit\Framework\TestCase;

final class ReduceConsumerTest extends TestCase
{
    public function testReducesArrayValuesAndMatchesArrayReduce(): void
    {
        $items = [1, 2, 3, 4];
        $callback = static fn (int $carry, int $item): int => $carry + $item;

        self::assertSame(
            \array_reduce($items, $callback, 10),
            LazyIterator::from($items)->reduce($callback, 10),
        );
    }

    public function testUsesNullInitialValueByDefault(): void
    {
        self::assertSame(
            \array_reduce([1, 2], static fn (mixed $carry, int $item): int => ($carry ?? 0) + $item),
            LazyIterator::from([1, 2])->reduce(
                static fn (mixed $carry, int $item): int => ($carry ?? 0) + $item,
            ),
        );
    }

    public function testReturnsInitialValueForEmptySource(): void
    {
        $callback = static fn (mixed $carry, mixed $item): mixed => [$carry, $item];

        self::assertSame([], \array_reduce([], $callback, []));
        self::assertSame([], LazyIterator::from([])->reduce($callback, []));
        self::assertNull(LazyIterator::from([])->reduce($callback));
    }

    public function testConsumesGeneratorSourceInOrderAndSupportsNamedArguments(): void
    {
        $calls = [];
        $source = static function (): \Generator {
            yield 'first' => 2;
            yield 'second' => 3;
            yield 'third' => 5;
        };
        $callback = static function (int $carry, int $item) use (&$calls): int {
            $calls[] = $item;
            return $carry * $item;
        };

        self::assertSame(
            30,
            LazyIterator::from($source())->reduce(callback: $callback, initial: 1),
        );
        self::assertSame([2, 3, 5], $calls);
    }

    public function testInvalidCallbackThrowsTypeError(): void
    {
        $this->expectException(\TypeError::class);

        (new ReduceConsumer())([1], 'not_a_callback');
    }
}
