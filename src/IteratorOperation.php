<?php

namespace Iterators;

interface IteratorOperation
{
    /**
     * Applies this operation lazily to an iterable source.
     *
     * @param iterable<array-key, mixed> $items The input iterable.
     * @param mixed ...$args Operation-specific arguments.
     * @return iterable<array-key, mixed>
     */
    public function __invoke(iterable $items, mixed ...$args): iterable;
}
