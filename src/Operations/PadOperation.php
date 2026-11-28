<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class PadOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        if (count($args) < 2) {
            throw new \ArgumentCountError(sprintf(
                'array_pad() expects exactly 3 arguments, %d given',
                count($args) + 1,
            ));
        }

        $length = self::coerceLength($args['length'] ?? $args[0] ?? null);
        if ($length === PHP_INT_MIN || abs($length) > 2147483647) {
            throw new \ValueError('array_pad(): Argument #2 ($length) must not exceed the maximum allowed array size');
        }

        $value = $args['value'] ?? $args[1] ?? null;
        $source = iterator_to_array((static function () use ($items): \Generator {
            yield from $items;
        })(), true);
        $paddingCount = abs($length) - count($source);

        if ($paddingCount <= 0) {
            yield from $source;
            return;
        }

        $result = [];
        $nextNumericKey = 0;

        if ($length < 0) {
            for ($i = 0; $i < $paddingCount; $i++) {
                $result[] = $value;
            }
        }

        foreach ($source as $key => $item) {
            if (is_int($key)) {
                $result[] = $item;
                $nextNumericKey++;
            } else {
                $result[$key] = $item;
            }
        }

        if ($length > 0) {
            for ($i = 0; $i < $paddingCount; $i++) {
                $result[$nextNumericKey++] = $value;
            }
        }

        yield from $result;
    }

    private static function coerceLength(int $length): int
    {
        return $length;
    }
}
