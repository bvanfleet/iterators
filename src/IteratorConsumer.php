<?php

namespace Iterators;

interface IteratorConsumer
{
    /**
     * Materializes the result of this consumer eagerly from an iterable source
     * and returns the result.
     * 
     * @param iterable $items The input iterable.
     * @param mixed ...$args Consumer-specific arguments.
     */
    public function __invoke(iterable $items, mixed ...$args): mixed;
}
