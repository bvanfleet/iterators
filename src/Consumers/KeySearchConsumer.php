<?php

namespace Iterators\Consumers;

use Iterators\IteratorConsumer;

final class KeySearchConsumer implements IteratorConsumer
{
    /**
     * @param iterable<array-key, mixed> $items
     */
    public function __invoke(iterable $items, mixed ...$args): int|string|false
    {
        if (! array_key_exists('needle', $args) && ! array_key_exists(0, $args)) {
            throw new \ArgumentCountError('key_search() expects at least 1 argument, 0 given');
        }

        $needle = array_key_exists('needle', $args) ? $args['needle'] : $args[0];
        $strict = array_key_exists('strict', $args) ? $args['strict'] : ($args[1] ?? false);
        $strict = self::normalizeStrict($strict);

        foreach ($items as $key => $value) {
            if ($strict ? $value === $needle : $value == $needle) {
                return $key;
            }
        }

        return false;
    }

    private static function normalizeStrict(?bool $strict): bool
    {
        return $strict ?? false;
    }
}
