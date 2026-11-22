<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class ReverseOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $preserveKeys = array_key_exists('preserve_keys', $args)
            ? $args['preserve_keys']
            : ($args[0] ?? false);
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
