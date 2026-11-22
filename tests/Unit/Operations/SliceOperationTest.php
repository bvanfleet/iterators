<?php

namespace Iterators\Tests\Unit\Operations;

use Iterators\LazyIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SliceOperationTest extends TestCase
{
    /** @param array<array-key, mixed> $items */
    #[DataProvider('sliceCases')]
    public function testSliceMatchesArraySlice(
        array $items,
        int $offset,
        ?int $length,
        bool $preserveKeys,
    ): void {
        self::assertSame(
            \array_slice($items, $offset, $length, $preserveKeys),
            LazyIterator::from($items)->slice($offset, $length, $preserveKeys)->toArray(),
        );
    }

    public function testSliceSupportsNativeNamedArguments(): void
    {
        $items = ['first' => 10, 4 => 20, 'third' => 30, 8 => 40];

        self::assertSame(
            \array_slice($items, offset: -3, length: 2, preserve_keys: true),
            LazyIterator::from($items)
                ->slice(offset: -3, length: 2, preserve_keys: true)
                ->toArray(),
        );
    }

    public function testNegativeOffsetAndLengthWorkWithGeneratorSources(): void
    {
        $source = static function (): \Generator {
            yield 'first' => 10;
            yield 4 => 20;
            yield 'third' => 30;
            yield 8 => 40;
        };
        $items = ['first' => 10, 4 => 20, 'third' => 30, 8 => 40];

        self::assertSame(
            \array_slice($items, -3, -1, true),
            LazyIterator::from($source())->slice(-3, -1, true)->toArray(),
        );
    }

    public function testNonnegativeSliceStopsReadingAfterRequestedLength(): void
    {
        $read = 0;
        $source = static function () use (&$read): \Generator {
            foreach ([10, 20, 30, 40] as $value) {
                $read++;
                yield $value;
            }
        };

        $result = LazyIterator::from($source())->slice(1, 1);
        self::assertSame(0, $read);
        self::assertSame([0 => 20], $result->toArray());
        self::assertSame(2, $read);
    }

    public function testZeroLengthSliceDoesNotReadTheSource(): void
    {
        $read = 0;
        $source = static function () use (&$read): \Generator {
            $read++;
            yield 10;
        };

        self::assertSame([], LazyIterator::from($source())->slice(0, 0)->toArray());
        self::assertSame(0, $read);
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, int, ?int, bool}>
     */
    public static function sliceCases(): iterable
    {
        $items = ['first' => 10, 4 => 20, 'third' => 30, 8 => 40, 'last' => 50];

        yield 'whole input' => [$items, 0, null, false];
        yield 'positive offset and length' => [$items, 1, 2, false];
        yield 'zero length' => [$items, 2, 0, false];
        yield 'offset after input' => [$items, 8, null, false];
        yield 'negative offset' => [$items, -2, null, false];
        yield 'negative offset and positive length' => [$items, -4, 2, false];
        yield 'positive offset and negative length' => [$items, 1, -1, false];
        yield 'negative offset and negative length' => [$items, -4, -1, false];
        yield 'preserve numeric keys' => [$items, 1, 3, true];
        yield 'string keys remain preserved' => [['first' => 10, 'second' => 20], 0, null, false];
        yield 'negative offset with preserved keys' => [$items, -3, null, true];
    }
}
