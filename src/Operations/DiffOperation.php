<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class DiffOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $others = self::arrays($args);
        foreach ($items as $key => $value) {
            if (! self::contains($others, $value)) {
                yield $key => $value;
            }
        }
    }

    /**
     * @param array<int|string, mixed> $args
     * @return list<array<array-key, mixed>>
     */
    private static function arrays(array $args): array
    {
        $others = [];
        $argumentNumber = 2;
        foreach ($args as $array) {
            if (! is_array($array)) {
                throw new \TypeError(sprintf(
                    'array_diff(): Argument #%d must be of type array, %s given',
                    $argumentNumber,
                    get_debug_type($array),
                ));
            }
            $others[] = $array;
            $argumentNumber++;
        }

        return $others;
    }

    /** @param list<array<array-key, mixed>> $arrays */
    private static function contains(array $arrays, mixed $value): bool
    {
        foreach ($arrays as $array) {
            foreach ($array as $candidate) {
                if ((string) $value === (string) $candidate) {
                    return true;
                }
            }
        }

        return false;
    }
}
