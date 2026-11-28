<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class CombineOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $inputValues = $args['values'] ?? $args[0] ?? null;
        if (! is_array($inputValues)) {
            throw new \TypeError(sprintf(
                'array_combine(): Argument #2 ($values) must be of type array, %s given',
                get_debug_type($inputValues),
            ));
        }

        $keys = [];
        foreach ($items as $key) {
            $keys[] = $key;
        }

        $values = [];
        foreach ($inputValues as $value) {
            $values[] = $value;
        }

        if (count($keys) !== count($values)) {
            throw new \ValueError(sprintf(
                'array_combine(): Argument #1 ($keys) and argument #2 ($values) must have the same number of elements',
            ));
        }

        foreach ($keys as $index => $key) {
            yield $key => $values[$index];
        }
    }
}
