<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class IntersectAssocOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $others = [];
        $argumentNumber = 2;
        foreach ($args as $array) {
            if (! is_array($array)) {
                throw new \TypeError(sprintf(
                    'array_intersect_assoc(): Argument #%d must be of type array, %s given',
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
                if (! self::hasKey($array, $key)
                    || (string) $value !== (string) $array[$key]) {
                    $foundInAll = false;
                    break;
                }
            }

            if ($foundInAll) {
                yield $key => $value;
            }
        }

    }

    /** @param array<array-key, mixed> $array */
    private static function hasKey(array $array, int|string $key): bool
    {
        foreach ($array as $candidateKey => $_) {
            if ($candidateKey === $key) {
                return true;
            }
        }

        return false;
    }
}
