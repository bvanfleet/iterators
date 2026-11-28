<?php

namespace Iterators\Tests\Unit;

use Iterators\Consumers\CountValuesConsumer;
use Iterators\Consumers\SumConsumer;
use Iterators\IteratorConsumer;
use Iterators\LazyIterator;
use Iterators\Operations\FilterOperation;
use Iterators\Operations\KeysOperation;
use Iterators\Operations\PadOperation;
use Iterators\Operations\ReverseOperation;
use Iterators\Operations\UniqueOperation;
use Iterators\Operations\ValuesOperation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LazyIteratorTest extends TestCase
{
    public function testFilterSupportsBothValuesAndKeys(): void
    {
        $operation = new FilterOperation();

        self::assertSame(
            ['b' => 2],
            iterator_to_array($operation(['a' => 1, 'b' => 2], fn (int $value): bool => $value === 2)),
        );
        self::assertSame(
            ['b' => 2],
            iterator_to_array($operation(['a' => 1, 'b' => 2], fn (string $key): bool => $key === 'b', ARRAY_FILTER_USE_KEY)),
        );
        self::assertSame(
            ['b' => 2],
            iterator_to_array($operation(['a' => 1, 'b' => 2], fn (int $value, string $key): bool => $value === 2 && $key === 'b', ARRAY_FILTER_USE_BOTH)),
        );
    }

    public function testKeysAndValuesOperations(): void
    {
        $items = ['first' => 10, 'second' => 20, 'third' => 30];

        self::assertSame(['second'], iterator_to_array((new KeysOperation())($items, 20, true)));
        self::assertSame([10, 20, 30], iterator_to_array((new ValuesOperation())($items)));
    }

    public function testReverseAndUniqueOperations(): void
    {
        self::assertSame(
            \array_reverse(['first', 'second', 'third']),
            iterator_to_array((new ReverseOperation())(['first', 'second', 'third'])),
        );
        self::assertSame(
            ['a' => ['id' => 1], 'b' => ['id' => 2]],
            iterator_to_array((new UniqueOperation())([
                'a' => ['id' => 1],
                'b' => ['id' => 2],
                'c' => ['id' => 1],
            ], fn (array $item): int => $item['id'])),
        );
    }

    public function testReverseMatchesNativeKeyPreservationBehavior(): void
    {
        $items = [5 => 'first', 'label' => 'named', 9 => 'last'];

        self::assertSame(
            \array_reverse($items),
            LazyIterator::from($items)->reverse()->toArray(),
        );
        self::assertSame(
            \array_reverse($items, true),
            LazyIterator::from($items)->reverse(preserve_keys: true)->toArray(),
        );
        self::assertSame(
            \array_reverse($items, false),
            LazyIterator::from($items)->reverse(preserve_keys: false)->toArray(),
        );
    }

    public function testLazyIteratorChainsOperations(): void
    {
        $result = LazyIterator::from(['a' => 1, 'b' => 2, 'c' => 3])
            ->filter(fn (int $value): bool => $value > 1)
            ->map(fn (int $value): int => $value * 10)
            ->values()
            ->toArray();

        self::assertSame([0 => 20, 1 => 30], $result);
    }

    /**
     * @param array<array-key, mixed> $items
     * @param list<mixed> $args
     */
    #[DataProvider('arrayOperationCases')]
    public function testArrayOperationsMatchPhpBuiltIns(string $method, array $items, array $args): void
    {
        self::assertSame(
            call_user_func_array('array_' . $method, [$items, ...$args]),
            LazyIterator::from($items)->{$method}(...$args)->toArray(),
            sprintf('The %s operation should match its PHP built-in.', $method),
        );
    }

    public function testCombineUsesValueIterationOrder(): void
    {
        self::assertSame(
            [10 => 'red', 20 => 'blue'],
            LazyIterator::from([10, 20])->combine(['first' => 'red', 'second' => 'blue'])->toArray(),
        );
    }

    public function testArrayOperationsSupportNativeNamedArguments(): void
    {
        self::assertSame(
            \array_chunk(['a' => 1, 'b' => 2, 'c' => 3], length: 2, preserve_keys: true),
            LazyIterator::from(['a' => 1, 'b' => 2, 'c' => 3])->chunk(length: 2, preserve_keys: true)->toArray(),
        );
        self::assertSame(
            \array_column([['id' => 10, 'name' => 'red']], column_key: 'name', index_key: 'id'),
            LazyIterator::from([['id' => 10, 'name' => 'red']])->column(column_key: 'name', index_key: 'id')->toArray(),
        );
        self::assertSame(
            \array_pad(['a'], length: 3, value: 'pad'),
            LazyIterator::from(['a'])->pad(length: 3, value: 'pad')->toArray(),
        );
        self::assertSame(
            ['a' => 2],
            LazyIterator::from(['a' => 1])->replace(replacements: ['a' => 2])->toArray(),
        );
    }

    public function testArrayOperationsAcceptGeneratorSources(): void
    {
        $source = static function (): \Generator {
            yield 3 => 'first';
            yield 7 => 'second';
            yield 9 => 'third';
        };

        self::assertSame(
            \array_chunk([3 => 'first', 7 => 'second', 9 => 'third'], 2, true),
            LazyIterator::from($source())->chunk(2, true)->toArray(),
        );
    }

    public function testReplaceStreamsAndAppendsUnmatchedReplacementKeys(): void
    {
        $read = 0;
        $source = static function () use (&$read): \Generator {
            $read++;
            yield 'first' => 10;
            $read++;
            yield 'second' => 20;
        };

        $result = LazyIterator::from($source())->replace(
            ['second' => 200, 'third' => 30],
            ['first' => 100],
        );

        self::assertSame(0, $read);
        $iterator = $result->getIterator();
        $iterator->rewind();

        self::assertSame(1, $read);
        self::assertSame(100, $iterator->current());
        self::assertSame(
            ['first' => 100, 'second' => 200, 'third' => 30],
            iterator_to_array($iterator),
        );
    }

    public function testPadOperationMatchesNativeArrayKeys(): void
    {
        $operation = new PadOperation();

        foreach ([
            [[5 => 'a'], 2, 0],
            [['name' => 'red', 7 => 'blue'], 3, 'pad'],
            [['name' => 'red', 7 => 'blue'], -4, 'pad'],
            [[5 => 'a'], 1, 0],
        ] as [$items, $length, $value]) {
            self::assertSame(
                \array_pad($items, $length, $value),
                iterator_to_array($operation($items, $length, $value)),
            );
        }
    }

    public function testPushAppendsLazilyUsingNextNumericKey(): void
    {
        $read = 0;
        $source = static function () use (&$read): \Generator {
            $read++;
            yield 'label' => 'first';
            $read++;
            yield 4 => 'second';
        };

        $result = LazyIterator::from($source())->push('third', 'fourth');

        self::assertSame(0, $read);
        $iterator = $result->getIterator();
        $iterator->rewind();
        self::assertSame(1, $read);
        self::assertSame(
            ['label' => 'first', 4 => 'second', 5 => 'third', 6 => 'fourth'],
            iterator_to_array($iterator),
        );

        $native = [-5 => 'existing'];
        \array_push($native, 'added');
        self::assertSame(
            $native,
            LazyIterator::from([-5 => 'existing'])->push('added')->toArray(),
        );
    }

    public function testConsumerReturnsTerminalResult(): void
    {
        $consumer = new SumConsumer();

        self::assertInstanceOf(IteratorConsumer::class, $consumer);
        self::assertSame(10, $consumer([1, 2, 3, 4]));
        self::assertSame(10, LazyIterator::from([1, 2, 3, 4])->sum());
    }

    public function testCountValuesConsumerCountsIntegerAndStringValues(): void
    {
        $consumer = new CountValuesConsumer();

        self::assertInstanceOf(IteratorConsumer::class, $consumer);
        self::assertSame(
            ['apple' => 2, 1 => 2, 'banana' => 1],
            $consumer(['apple', 1, 'banana', 'apple', '1']),
        );
        self::assertSame(
            ['apple' => 2, 1 => 2, 'banana' => 1],
            LazyIterator::from((static function (): \Generator {
                yield 'apple';
                yield 1;
                yield 'banana';
                yield 'apple';
                yield '1';
            })())->count_values(),
        );
    }

    public function testUnsupportedMethodThrows(): void
    {
        $this->expectException(\BadMethodCallException::class);
        $this->expectExceptionMessage("Method 'missing' is not supported.");

        // todo: revert back to Lazyiterator::from()->missing() and add phpstan ignore comment
        LazyIterator::from([])->__call('missing', []);
    }

    /**
     * @return iterable<string, array{string, array<array-key, mixed>, list<mixed>}>
     */
    public static function arrayOperationCases(): iterable
    {
        yield 'chunk' => ['chunk', ['a' => 1, 'b' => 2, 'c' => 3], [2, true]];
        yield 'column' => ['column', [['id' => 10, 'name' => 'red'], ['id' => 20, 'name' => 'blue']], ['name', 'id']];
        yield 'flip' => ['flip', ['red' => 'r', 'blue' => 'b'], []];
        yield 'combine' => ['combine', ['red', 'blue'], [['r', 'b']]];
        yield 'diff' => ['diff', ['a' => 1, 'b' => 2, 'c' => 3], [[2]]];
        yield 'diff_assoc' => ['diff_assoc', ['a' => 1, 'b' => 2], [['a' => 1]]];
        yield 'diff_key' => ['diff_key', ['a' => 1, 'b' => 2], [['a' => 3]]];
        yield 'intersect' => ['intersect', ['a' => 1, 'b' => 2, 'c' => 3], [[2, 3]]];
        yield 'intersect_assoc' => ['intersect_assoc', ['a' => 1, 'b' => 2], [['b' => 2]]];
        yield 'intersect_key' => ['intersect_key', ['a' => 1, 'b' => 2], [['b' => 3]]];
        yield 'merge' => ['merge', ['name' => 'red', 0 => 'first'], [['name' => 'blue', 1 => 'second']]];
        yield 'replace' => ['replace', ['a' => 1, 'b' => 2], [['b' => 3, 'c' => 4]]];
        yield 'replace_recursive' => ['replace_recursive', ['colors' => ['primary' => 'red', 'secondary' => 'blue']], [['colors' => ['primary' => 'green']]]];
        yield 'pad' => ['pad', [1, 2], [4, 0]];
    }
}
