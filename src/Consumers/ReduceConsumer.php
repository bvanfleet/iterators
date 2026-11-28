<?php

namespace Iterators\Consumers;

use Iterators\IteratorConsumer;

final class ReduceConsumer implements IteratorConsumer
{
    /**
     * @param iterable<array-key, mixed> $items
     */
    public function __invoke(iterable $items, mixed ...$args): mixed
    {
        if (! array_key_exists('callback', $args) && ! array_key_exists(0, $args)) {
            throw new \ArgumentCountError('array_reduce() expects at least 2 arguments, 1 given');
        }

        $callback = array_key_exists('callback', $args) ? $args['callback'] : $args[0];
        if (! is_callable($callback)) {
            throw new \TypeError(sprintf(
                'array_reduce(): Argument #2 ($callback) must be a valid callback, %s given',
                get_debug_type($callback),
            ));
        }

        $accumulator = array_key_exists('initial', $args) ? $args['initial'] : ($args[1] ?? null);
        foreach ($items as $item) {
            $accumulator = $callback($accumulator, $item);
        }

        return $accumulator;
    }
}
