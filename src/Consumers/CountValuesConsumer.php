<?php

namespace Iterators\Consumers;

use Iterators\IteratorConsumer;

class CountValuesConsumer implements IteratorConsumer
{
    /**
     * @param iterable<array-key, mixed> $items
     * @return array<int|string, int>
     */
    public function __invoke(iterable $items, mixed ...$args): mixed
    {
        $counts = [];

        foreach ($items as $item) {
            if (!is_int($item) && !is_string($item)) {
                trigger_error(sprintf(
                    'array_count_values(): Can only count string and int values, %s given',
                    get_debug_type($item),
                ), E_USER_WARNING);
                continue;
            }

            $counts[$item] = ($counts[$item] ?? 0) + 1;
        }

        return $counts;
    }
}
