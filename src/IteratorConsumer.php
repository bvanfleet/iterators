<?php

namespace Iterators;

interface IteratorConsumer
{
    /**
     * Consumes an iterable source and returns a terminal result.
     *
     * @param iterable<array-key, mixed> $items The input iterable.
     * @param mixed ...$args Consumer-specific arguments.
     */
    public function __invoke(iterable $items, mixed ...$args): mixed;
}
