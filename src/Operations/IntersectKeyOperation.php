<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class IntersectKeyOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $others = [];
        $argumentNumber = 2;
        foreach ($args as $array) {
            if (! is_array($array)) {
                throw new \TypeError(sprintf(
                    'array_intersect_key(): Argument #%d must be of type array, %s given',
                    $argumentNumber,
                    get_debug_type($array),
                ));
            }
            $others[] = $array;
            $argumentNumber++;
        }

        foreach ($items as $key => $value) {
            $foundInAll = true;
            foreach ($others as $array) {
                $found = false;
                foreach ($array as $candidateKey => $_) {
                    if ($candidateKey === $key) {
                        $found = true;
                        break;
                    }
                }
                if (! $found) {
                    $foundInAll = false;
                    break;
                }
            }

            if ($foundInAll) {
                yield $key => $value;
            }
        }
    }
}
