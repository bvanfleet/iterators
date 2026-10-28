<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class ChunkOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $length = $args['length'] ?? $args[0] ?? null;
        $preserveKeys = $args['preserve_keys'] ?? $args[1] ?? false;

        if (! is_int($length)) {
            throw new \TypeError(sprintf(
                'array_chunk(): Argument #2 ($length) must be of type int, %s given',
                get_debug_type($length),
            ));
        }
        if ($length < 1) {
            throw new \ValueError('array_chunk(): Argument #2 ($length) must be greater than 0');
        }

        $chunk = [];
        $nextIndex = 0;

        foreach ($items as $key => $value) {
            if ($preserveKeys) {
                $chunk[$key] = $value;
            } else {
                $chunk[$nextIndex++] = $value;
            }

            if (count($chunk) === $length) {
                yield $chunk;
                $chunk = [];
                $nextIndex = 0;
            }
        }

        if ($chunk !== []) {
            yield $chunk;
        }
    }
}
