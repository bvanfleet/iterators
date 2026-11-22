<?php

namespace Iterators;

/**
 * @template TKey of array-key
 * @template TValue
 *
 * @implements \IteratorAggregate<TKey, TValue>
 */
class OrderedIterator implements \IteratorAggregate
{
    /** @var array<TKey, TValue> */
    private array $items;

    /**
     * @param iterable<TKey, TValue> $source
     */
    private function __construct(iterable $source)
    {
        $this->items = [];
        foreach ($source as $k => $v) {
            $this->items[$k] = $v;
        }
    }

    /**
     * @template TFromKey of array-key
     * @template TFromValue
     * @param iterable<TFromKey, TFromValue> $source
     * @return self<TFromKey, TFromValue>
     */
    public static function from(iterable $source): self
    {
        return new self($source);
    }

    /** @return \Traversable<TKey, TValue> */
    public function getIterator(): \Traversable
    {
        yield from $this->items;
    }

    /** @return self<TKey, TValue> */
    public function sort(?callable $cmp = null): self
    {
        if ($cmp !== null) {
            uasort($this->items, $cmp);
        } else {
            asort($this->items);
        }

        return $this;
    }

    /** @return self<TKey, TValue> */
    public function reverse(): self
    {
        $reversed = [];
        $keys = [];
        foreach ($this->items as $key => $_) {
            $keys[] = $key;
        }

        for ($index = count($keys) - 1; $index >= 0; $index--) {
            $key = $keys[$index];
            $reversed[$key] = $this->items[$key];
        }

        $this->items = $reversed;

        return $this;
    }
}
