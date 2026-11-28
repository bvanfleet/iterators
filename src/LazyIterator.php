<?php

namespace Iterators;

use Iterators\Consumers\CountValuesConsumer;
use Iterators\Consumers\KeyFirstConsumer;
use Iterators\Consumers\KeyLastConsumer;
use Iterators\Consumers\KeySearchConsumer;
use Iterators\Consumers\ReduceConsumer;
use Iterators\Consumers\SumConsumer;
use Iterators\Operations\ChunkOperation;
use Iterators\Operations\ColumnOperation;
use Iterators\Operations\CombineOperation;
use Iterators\Operations\DiffAssocOperation;
use Iterators\Operations\DiffKeyOperation;
use Iterators\Operations\DiffOperation;
use Iterators\Operations\FilterOperation;
use Iterators\Operations\FlipOperation;
use Iterators\Operations\IntersectAssocOperation;
use Iterators\Operations\IntersectKeyOperation;
use Iterators\Operations\IntersectOperation;
use Iterators\Operations\IntersectUKeyOperation;
use Iterators\Operations\KeysOperation;
use Iterators\Operations\MapOperation;
use Iterators\Operations\MergeOperation;
use Iterators\Operations\PadOperation;
use Iterators\Operations\PushOperation;
use Iterators\Operations\ReplaceOperation;
use Iterators\Operations\ReplaceRecursiveOperation;
use Iterators\Operations\ReverseOperation;
use Iterators\Operations\SliceOperation;
use Iterators\Operations\UniqueOperation;
use Iterators\Operations\UDiffOperation;
use Iterators\Operations\ValuesOperation;

/**
 * @template TKey of array-key
 * @template TValue
 *
 * @implements \IteratorAggregate<TKey, TValue>
 *
 * @method self<TKey, mixed> map(?callable $callback, array<array-key, mixed> ...$arrays)
 * @method self<TKey, TValue> filter(?callable $callback = null, int $mode = 0)
 * @method self<int, TValue> keys(mixed $search_value = null, bool $strict = false)
 * @method self<int, TValue> values()
 * @method self<array-key, TValue> slice(int $offset = 0, ?int $length = null, bool $preserve_keys = false)
 * @method self<array-key, TValue> reverse(bool $preserve_keys = true)
 * @method self<TKey, TValue> unique(?callable $key_selector = null)
 * @method self<int, array<array-key, TValue>> chunk(int $length, bool $preserve_keys = false)
 * @method self<array-key, mixed> column(int|string|null $column_key, int|string|null $index_key = null)
 * @method self<array-key, TKey> flip()
 * @method self<TKey, mixed> combine(array<array-key, mixed> $values)
 * @method self<TKey, TValue> diff(array<array-key, mixed> ...$arrays)
 * @method self<TKey, TValue> diff_assoc(array<array-key, mixed> ...$arrays)
 * @method self<TKey, TValue> diff_key(array<array-key, mixed> ...$arrays)
 * @method self<TKey, TValue> udiff(array<array-key, mixed>|callable ...$arraysAndComparator)
 * @method self<TKey, TValue> intersect(array<array-key, mixed> ...$arrays)
 * @method self<TKey, TValue> intersect_assoc(array<array-key, mixed> ...$arrays)
 * @method self<TKey, TValue> intersect_key(array<array-key, mixed> ...$arrays)
 * @method self<TKey, TValue> intersect_ukey(array<array-key, mixed>|callable ...$arraysAndComparator)
 * @method self<array-key, TValue> merge(array<array-key, mixed> ...$arrays)
 * @method self<array-key, TValue> replace(array<array-key, mixed> ...$replacements)
 * @method self<array-key, TValue> replace_recursive(array<array-key, mixed> ...$replacements)
 * @method self<array-key, TValue> pad(int $length, mixed $value)
 * @method self<array-key, TValue> push(mixed ...$values)
 * @method mixed sum()
 * @method array<int|string, int> count_values()
 * @method int|string|null key_first()
 * @method int|string|null key_last()
 * @method int|string|false key_search(mixed $needle, bool $strict = false)
 * @method mixed reduce(callable $callback, mixed $initial = null)
 */
class LazyIterator implements \IteratorAggregate
{
    /**
     * @param iterable<TKey, TValue> $source
     */
    private function __construct(private readonly iterable $source)
    {
    }

    /** @var array<string, class-string<IteratorConsumer|IteratorOperation>> */
    private static array $dispatch = [
        'map' => MapOperation::class,
        'filter' => FilterOperation::class,
        'keys' => KeysOperation::class,
        'values' => ValuesOperation::class,
        'slice' => SliceOperation::class,
        'reverse' => ReverseOperation::class,
        'unique' => UniqueOperation::class,
        'chunk' => ChunkOperation::class,
        'column' => ColumnOperation::class,
        'flip' => FlipOperation::class,
        'combine' => CombineOperation::class,
        'diff' => DiffOperation::class,
        'diff_assoc' => DiffAssocOperation::class,
        'diff_key' => DiffKeyOperation::class,
        'udiff' => UDiffOperation::class,
        'intersect' => IntersectOperation::class,
        'intersect_assoc' => IntersectAssocOperation::class,
        'intersect_key' => IntersectKeyOperation::class,
        'intersect_ukey' => IntersectUKeyOperation::class,
        'merge' => MergeOperation::class,
        'replace' => ReplaceOperation::class,
        'replace_recursive' => ReplaceRecursiveOperation::class,
        'pad' => PadOperation::class,
        'push' => PushOperation::class,
        'sum' => SumConsumer::class,
        'count_values' => CountValuesConsumer::class,
        'key_first' => KeyFirstConsumer::class,
        'key_last' => KeyLastConsumer::class,
        'key_search' => KeySearchConsumer::class,
        'reduce' => ReduceConsumer::class,
    ];

    /**
     * @template TFromKey of array-key
     * @template TFromValue
     * @param iterable<TFromKey, TFromValue> $source
     * @return self<TFromKey, TFromValue>
     */
    public static function from(iterable $source): self
    {
        return new self($source);
    }

    /**
     * @return \Generator<TKey, TValue>
     */
    public function getIterator(): \Generator
    {
        yield from $this->source;
    }

    /** @return array<TKey, TValue> */
    public function toArray(): array
    {
        return iterator_to_array($this->source);
    }

    /** @param array<int|string, mixed> $arguments */
    public function __call(string $name, array $arguments): mixed
    {
        $class = self::$dispatch[$name]
            ?? throw new \BadMethodCallException("Method '$name' is not supported.");

        $handler = new $class();
        if ($handler instanceof IteratorConsumer) {
            return $handler($this->source, ...$arguments);
        }

        return new self($handler($this->source, ...$arguments));
    }
}
