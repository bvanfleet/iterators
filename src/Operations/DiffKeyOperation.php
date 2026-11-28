<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class DiffKeyOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $others = [];
        $argumentNumber = 2;
        foreach ($args as $array) {
            if (! is_array($array)) {
                throw new \TypeError(sprintf(
                    'array_diff_key(): Argument #%d must be of type array, %s given',
                    $argumentNumber,
                    get_debug_type($array),
                ));
            }
            $others[] = $array;
            $argumentNumber++;
        }

        foreach ($items as $key => $value) {
            $found = false;
            foreach ($others as $array) {
                foreach ($array as $candidateKey => $_) {
                    if ($candidateKey !== $key) {
                        continue;
                    }

                    $found = true;
                    break;
                }
                if ($found) {
                    break;
                }
            }

            if (! $found) {
                yield $key => $value;
            }
        }
    }
}
