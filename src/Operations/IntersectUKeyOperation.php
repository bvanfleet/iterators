<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class IntersectUKeyOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        [$arrays, $comparator] = self::parseArguments($args);

        foreach ($items as $key => $value) {
            if (self::isPresentInEveryArray($arrays, $key, $comparator)) {
                yield $key => $value;
            }
        }
    }

    /**
     * @param array<int|string, mixed> $args
     * @return array{list<array<array-key, mixed>>, callable(mixed, mixed): mixed}
     */
    private static function parseArguments(array $args): array
    {
        if ($args === []) {
            throw new \ArgumentCountError('array_intersect_ukey() expects at least 2 arguments, 1 given');
        }

        if (array_key_exists('key_compare_func', $args)) {
            $comparator = $args['key_compare_func'];
            unset($args['key_compare_func']);
            $args = array_values($args);
        } else {
            $comparator = array_pop($args);
        }

        if (! is_callable($comparator)) {
            throw new \TypeError(sprintf(
                'array_intersect_ukey(): Argument #%d ($key_compare_func) must be a valid callback, %s given',
                count($args) + 2,
                get_debug_type($comparator),
            ));
        }

        $arrays = [];
        foreach ($args as $index => $array) {
            if (! is_array($array)) {
                throw new \TypeError(sprintf(
                    'array_intersect_ukey(): Argument #%d must be of type array, %s given',
                    $index + 2,
                    get_debug_type($array),
                ));
            }
            $arrays[] = $array;
        }

        return [$arrays, $comparator];
    }

    /**
     * @param list<array<array-key, mixed>> $arrays
     * @param callable(mixed, mixed): mixed $comparator
     */
    private static function isPresentInEveryArray(array $arrays, int|string $key, callable $comparator): bool
    {
        foreach ($arrays as $array) {
            $found = false;
            foreach ($array as $candidateKey => $_) {
                if ($comparator($key, $candidateKey) == 0) {
                    $found = true;
                    break;
                }
            }

            if (! $found) {
                return false;
            }
        }

        return true;
    }
}
