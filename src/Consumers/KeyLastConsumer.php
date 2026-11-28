<?php

namespace Iterators\Consumers;

use Iterators\IteratorConsumer;

final class KeyLastConsumer implements IteratorConsumer
{
    /**
     * @param iterable<array-key, mixed> $items
     */
    public function __invoke(iterable $items, mixed ...$args): int|string|null
    {
        $lastKey = null;
        foreach ($items as $key => $_) {
            $lastKey = $key;
        }

        return $lastKey;
    }
}
