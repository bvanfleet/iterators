<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class FilterOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $callback = array_key_exists('callback', $args) ? $args['callback'] : ($args[0] ?? null);
        $mode = array_key_exists('mode', $args) ? $args['mode'] : ($args[1] ?? 0);

        if (! is_null($callback) && ! is_callable($callback)) {
            throw new \TypeError(sprintf(
                'array_filter(): Argument #2 ($callback) must be a valid callback or null, %s given',
                get_debug_type($callback),
            ));
        }

        $mode = self::normalizeMode($mode);

        foreach ($items as $key => $value) {
            $keep = match ($mode) {
                ARRAY_FILTER_USE_KEY => $callback ? $callback($key) : $value,
                ARRAY_FILTER_USE_BOTH => $callback ? $callback($value, $key) : $value,
                default => $callback ? $callback($value) : $value,
            };

            if ($keep) {
                yield $key => $value;
            }
        }
    }

    private static function normalizeMode(?int $mode): int
    {
        return $mode ?? 0;
    }
}
