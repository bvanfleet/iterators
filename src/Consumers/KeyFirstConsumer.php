<?php

namespace Iterators\Consumers;

use Iterators\IteratorConsumer;

final class KeyFirstConsumer implements IteratorConsumer
{
    /**
     * @param iterable<array-key, mixed> $items
     */
    public function __invoke(iterable $items, mixed ...$args): int|string|null
    {
        foreach ($items as $key => $_) {
            return $key;
        }

        return null;
    }
}
