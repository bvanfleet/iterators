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
        $mode ??= 0;

        if (! in_array($mode, [0, ARRAY_FILTER_USE_KEY, ARRAY_FILTER_USE_BOTH], true)) {
            throw new \ValueError(
                'array_filter(): Argument #3 ($mode) must be one of ARRAY_FILTER_USE_VALUE, ARRAY_FILTER_USE_KEY, or ARRAY_FILTER_USE_BOTH',
            );
        }

        return $mode;
    }
}
