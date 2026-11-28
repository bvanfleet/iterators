---
title: Library Design Philosophy
---

# Design philosophy

## What this library is for

Iterators brings familiar PHP array-style operations to any `iterable`, including
arrays, generators, and traversable data sources. Its purpose is to let
developers express transformations as a readable pipeline without first
requiring every input to be an array.

It is an experimental library, not a drop-in replacement for PHP's array
functions. The fluent API and operation semantics are still evolving, and some
PHP array behavior is intentionally adapted to work with iterable pipelines.
For the implemented methods and known limitations, see the [README](../README.md).

## Lazy transformations, explicit results

Operations such as `filter()`, `map()`, and `values()` expose another iterable.
They are designed to process values as the result is consumed, so intermediate
steps do not normally build a complete array. This makes it possible to connect
an input source directly to later transformations:

```php
use Iterators\LazyIterator;

$activeRows = LazyIterator::from($rows)
    ->filter(fn (array $row): bool => $row['active'])
    ->map(fn (array $row): array => transform($row));

foreach ($activeRows as $row) {
    process($row);
}
```

In this example, values flow through the pipeline as the loop requests them.
Calling `toArray()` instead materializes the result as an array; terminal
consumers such as `sum()` consume the iterable and return a final value:

```php
use Iterators\LazyIterator;

$total = LazyIterator::from($values)
    ->map(fn (int $value): int => $value * 2)
    ->sum();
```

Laziness is not the same as replayability. A pipeline over a one-shot source,
such as a generator, may itself only be consumed once. Plan
source ownership and iteration accordingly.

## Memory is the priority, not raw speed

The main design goal is to avoid unnecessary intermediate arrays and make
iterable sources practical to process. It is not to make every operation faster
than PHP's built-in array functions. Native `array_*` functions are highly
optimized for arrays, while this library runs in PHP and uses iterable
processing; a fluent pipeline can therefore be slower when the input is already
an array and speed is the only concern.

Memory use also depends on the operation:

- Streaming transformations can process values without retaining the complete
  input.
- `reverse()` buffers the source because it cannot yield the last item first
  without reaching the end.
- `slice()` buffers the source for negative offsets or lengths because those
  positions are defined relative to the end of the input.
- `pad()` buffers the source to determine how many values to add.
- `unique()` retains distinct candidates or selector results to detect duplicates. It uses indexed lookups for scalar, object, and resource candidates, while array candidates require strict comparisons against earlier array candidates.
- `toArray()` intentionally retains the complete result. Some consumers also
  build result collections: `count_values()` stores a count for each distinct
  integer or string value. Scalar consumers such as `sum()`, `key_first()`,
  `key_last()`, `key_search()`, and `reduce()` instead retain only their
  accumulator or current result, though they still consume their source as
  required by their behavior.

These costs are part of an operation's behavior, not an implementation detail
to hide. Choose operations with the input size and memory budget in mind; do
not assume that using an iterable makes every pipeline constant-memory.

## Fluent API and strategies

The fluent API describes transformations in the order they happen:

```php
use Iterators\LazyIterator;

$result = LazyIterator::from($data)
    ->filter($predicate)
    ->map($mapFn)
    ->filter($secondPredicate)
    ->values();
```

This makes a multi-step pipeline easier to read than deeply nested function
calls, and avoids the intermediate arrays those calls can produce. The
`LazyIterator` wrapper dispatches method names to small, invokable strategy
objects:

- **Operations** transform an iterable and return an iterable.
- **Consumers** finish processing and return a final value; they are not
  further transformations.

This separation keeps dispatch and pipeline behavior distinct from each
operation's implementation. Operation objects can also be used directly,
without the fluent wrapper.

## Familiar behavior, iterable-first implementation

PHP's `array_*` functions are useful references for names, argument shapes,
and expected behavior. They are not necessarily suitable internal
implementations: an array function may require materializing an iterable and
therefore defeat the purpose of the pipeline.

Implementations should work naturally with iterable inputs and preserve
relevant PHP semantics where practical. Where array behavior cannot fit a
streaming API, the library may adapt it. For example, `push()` yields the
original values followed by appended values; it does not return the element
count that `array_push()` returns. Operations that require information from the
whole input may buffer it, and that trade-off should be clear.

The library does not promise complete compatibility with every edge case of
PHP's array functions. It is still developing its API, and individual methods
have documented limitations. Check the [current API and known gaps](../README.md)
before relying on a specific behavior.

## When to choose this library

This library may suit a use case when:

- The input is a generator, traversable, or other iterable that should be
  processed without first converting it to an array.
- A sequence of transformations is clearer as a fluent pipeline.
- Avoiding intermediate arrays matters more than matching native array
  performance.
- The operations and PHP behavior currently supported by the project meet the
  application's requirements.

Prefer native array functions when the data is already an array, exact built-in
edge-case compatibility is essential, or raw execution speed is the primary
requirement. Also consider the memory cost of any buffering operation and
whether the input source can be consumed more than once.
