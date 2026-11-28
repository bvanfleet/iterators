<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class SliceOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $offset = array_key_exists('offset', $args) ? $args['offset'] : ($args[0] ?? 0);
        $length = $args['length'] ?? $args[1] ?? null;
        $preserveKeys = array_key_exists('preserve_keys', $args)
            ? $args['preserve_keys']
            : ($args[2] ?? false);

        if (! is_int($offset)) {
            throw new \TypeError(sprintf(
                'array_slice(): Argument #2 ($offset) must be of type int, %s given',
                get_debug_type($offset),
            ));
        }

        if ($length !== null && ! is_int($length)) {
            throw new \TypeError(sprintf(
                'array_slice(): Argument #3 ($length) must be of type ?int, %s given',
                get_debug_type($length),
            ));
        }

        if (! is_bool($preserveKeys)) {
            throw new \TypeError(sprintf(
                'array_slice(): Argument #4 ($preserve_keys) must be of type bool, %s given',
                get_debug_type($preserveKeys),
            ));
        }

        if ($length === 0) {
            return;
        }

        if ($offset < 0 || ($length !== null && $length < 0)) {
            $entries = [];
            foreach ($items as $key => $value) {
                $entries[] = [$key, $value];
            }

            $count = count($entries);
            $start = $offset < 0 ? max($count + $offset, 0) : min($offset, $count);
            $end = $length === null
                ? $count
                : ($length < 0 ? max($count + $length, 0) : min($start + $length, $count));
            $nextIndex = 0;

            for ($position = $start; $position < $end; $position++) {
                [$key, $value] = $entries[$position];
                if ($preserveKeys || is_string($key)) {
                    yield $key => $value;
                } else {
                    yield $nextIndex++ => $value;
                }
            }

            return;
        }

        $position = 0;
        $yielded = 0;
        $nextIndex = 0;

        foreach ($items as $key => $value) {
            if ($position++ < $offset) {
                continue;
            }

            if ($length !== null && $yielded >= $length) {
                break;
            }

            if ($preserveKeys || is_string($key)) {
                yield $key => $value;
            } else {
                yield $nextIndex++ => $value;
            }
            $yielded++;

            if ($length !== null && $yielded >= $length) {
                break;
            }
        }
    }
}
