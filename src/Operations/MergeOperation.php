<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class MergeOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $merged = [];

        foreach ($items as $key => $value) {
            if (is_int($key)) {
                $merged[] = $value;
            } else {
                $merged[$key] = $value;
            }
        }

        $argumentNumber = 2;
        foreach ($args as $array) {
            if (! is_array($array)) {
                throw new \TypeError(sprintf(
                    'array_merge(): Argument #%d must be of type array, %s given',
                    $argumentNumber,
                    get_debug_type($array),
                ));
            }

            foreach ($array as $key => $value) {
                if (is_int($key)) {
                    $merged[] = $value;
                } else {
                    $merged[$key] = $value;
                }
            }
            $argumentNumber++;
        }

        yield from $merged;
    }
}
