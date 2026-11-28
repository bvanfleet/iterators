<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class MapOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        if (! array_key_exists(0, $args) && ! array_key_exists('callback', $args)) {
            throw new \ArgumentCountError('array_map() expects at least 2 arguments, 1 given');
        }

        $callback = array_key_exists('callback', $args) ? $args['callback'] : $args[0];
        $additionalArrays = array_slice($args, 1);

        if ($callback !== null && ! is_callable($callback)) {
            throw new \InvalidArgumentException('A valid callback function must be provided.');
        }

        foreach ($additionalArrays as $index => $array) {
            if (! is_array($array)) {
                throw new \TypeError(sprintf(
                    'array_map(): Argument #%d ($arrays) must be of type array, %s given',
                    $index + 3,
                    get_debug_type($array),
                ));
            }
        }

        if ($additionalArrays !== []) {
            yield from self::mapMultiple($items, $callback, $additionalArrays);
            return;
        }

        foreach ($items as $key => $value) {
            yield $key => $callback === null ? $value : $callback($value, $key);
        }
    }

    /**
     * @param iterable<array-key, mixed> $items
     * @param array<array-key, mixed> $additionalArrays
     * @return iterable<array-key, mixed>
     */
    private static function mapMultiple(iterable $items, ?callable $callback, array $additionalArrays): iterable
    {
        $additionalIterators = array_map(
            static fn (array $array): \ArrayIterator => new \ArrayIterator($array),
            $additionalArrays,
        );
        $maxAdditionalCount = max(array_map('count', $additionalArrays));
        $source = is_array($items)
            ? new \ArrayIterator($items)
            : new \IteratorIterator($items);
        $source->rewind();
        foreach ($additionalIterators as $iterator) {
            $iterator->rewind();
        }
        $position = 0;
        $outputIndex = 0;

        while ($source->valid() || $position < $maxAdditionalCount) {
            $arguments = [$source->valid() ? $source->current() : null];
            foreach ($additionalIterators as $iterator) {
                $arguments[] = $iterator->valid() ? $iterator->current() : null;
            }

            yield $outputIndex++ => $callback === null
                ? $arguments
                : $callback(...$arguments);

            if ($source->valid()) {
                $source->next();
            }
            foreach ($additionalIterators as $iterator) {
                if ($iterator->valid()) {
                    $iterator->next();
                }
            }
            $position++;
        }
    }
}
