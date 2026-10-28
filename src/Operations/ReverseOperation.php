<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class ReverseOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $preserveKeys = $args[0] ?? true;
        $values = [];
        foreach ($items as $key => $value) {
            $values[] = [$key, $value];
        }

        for ($index = count($values) - 1; $index >= 0; $index--) {
            [$key, $value] = $values[$index];

            if ($preserveKeys || is_string($key)) {
                yield $key => $value;
            } else {
                yield $value;
            }
        }
    }
}
