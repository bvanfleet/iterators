<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class FlipOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $flipped = [];
        foreach ($items as $key => $value) {
            if (! is_int($value) && ! is_string($value)) {
                trigger_error(sprintf(
                    'array_flip(): Can only flip string and integer values, %s given',
                    get_debug_type($value),
                ), E_USER_WARNING);
                continue;
            }

            $flipped[$value] = $key;
        }

        yield from $flipped;
    }
}
