---
title: Consumers, Materializers, and Operations
summary: How the library dispatches iterable operations, consumes pipelines, and materializes ordered data.
---

The library has three useful architectural roles:

- **Operation:** transforms an iterable and returns another iterable, so it can
  remain part of a pipeline.
- **Consumer:** iterates a source to produce a terminal result rather than
  another pipeline step.
- **Materializer:** reads iterable data into an in-memory representation so
  work that needs the complete input can be performed.

These are distinctions about data flow and memory, not a guarantee that every
operation is constant-memory or that every consumer builds an array.

## Dispatch and evaluation

`LazyIterator` stores an `iterable` source. Its dynamic method dispatch maps
supported method names to operation or consumer classes:

- An `IteratorOperation` accepts an iterable and operation-specific arguments,
  returning an iterable. `LazyIterator` wraps that iterable in another
  `LazyIterator`, allowing the call to be chained.
- An `IteratorConsumer` accepts an iterable and returns its final result
  directly. It does not return a `LazyIterator`.
- An unsupported method raises `BadMethodCallException`; an invalid handler
  registration raises `LogicException`.

The current operations are generator-based. Constructing a pipeline does not
normally run its callbacks or read its source; iteration starts that work.
However, a generator can consume and retain the entire input before producing
its first output. “Lazy” therefore describes when evaluation starts and how
results are exposed, not necessarily constant memory or immediate first-item
output.

`toArray()` is an explicit terminal materialization. It consumes the source
with `iterator_to_array()`. Likewise, a consumer consumes its source when
called. A pipeline backed by a generator is generally one-shot: consuming it
with a consumer or materializing it can leave that same source exhausted.
Arrays and some other iterables may be traversed again, but callers should not
assume all iterables are replayable.

## Operations: streaming and stateful

The operation interface is `IteratorOperation::__invoke(iterable $items, mixed
...$args): iterable`. Current operation implementations include:

| Memory behavior | Implemented methods | What is retained or delayed |
| --------------- | ------------------ | ---------------------------- |
| Streaming, with small per-item or per-chunk work | `map()`, `filter()`, `keys()`, `values()`, `column()`, `chunk()`, `slice()` | Values are yielded as the source is traversed. `chunk()` retains the current chunk; the other operations do not need to retain the complete source for ordinary processing. `slice()` buffers when its offset or length is negative because those cases depend on the source end. |
| Streaming with operation-specific state | `push()`, `replace()`, `diff()`, `diff_assoc()`, `diff_key()`, `intersect()`, `intersect_assoc()`, `intersect_key()` | `push()` tracks the next numeric key; `replace()` retains replacement entries and any unmatched entries until the source ends. The difference and intersection operations retain their array arguments and scan those arrays while streaming the source. |
| Stateful duplicate detection | `unique()` | Retains distinct candidates, so memory grows with the number of distinct values. Scalar, object, and resource candidates use indexed lookups; array candidates use strict comparisons against prior array candidates. |
| Buffers the source or full output before yielding | `reverse()`, `combine()`, `flip()`, `merge()`, `pad()`, `replace_recursive()` | These need data from the complete source or the complete result before they can provide the expected output. Their memory cost grows with input or output size. |

This table describes the current implementation, not a promise of complete native-array compatibility. `map()` accepts multiple input arrays and pairs values by iteration order, but when given one source it preserves keys and passes both value and key to the callback. `replace()` and `push()` produce iterable output rather than the scalar return values of their PHP array counterparts. See the [roadmap](../roadmap.md) for the broader inventory and compatibility gaps.

## Consumers

The consumer interface is `IteratorConsumer::__invoke(iterable $items, mixed
...$args): mixed`. The current consumers have different memory profiles:

- `sum()` walks the source and maintains a running total, so it needs only a
  scalar accumulator beyond the source.
- `count_values()` returns a count map keyed by each distinct integer or
  string value. It emits a PHP warning and skips values of other types; its
  result memory grows with the number of distinct countable values.
- `key_first()` returns the first key, or `null` for an empty source, and stops
  after reading the first item.
- `key_last()` returns the last key, or `null` for an empty source. It must
  traverse the entire iterable but retains only the current key.
- `key_search()` returns the first key whose value matches the needle, or
  `false` when no value matches. It uses loose comparison by default, supports
  strict comparison, and stops at the first match.
- `reduce()` passes an accumulator and each source value to a callback in
  iteration order, then returns the final accumulator. It consumes the source
  once and returns the initial value unchanged for an empty source.

All consumers are terminal calls in the fluent API. They consume the input
when invoked, and their result cannot be followed by another iterator operation.
This is why “consumer” means terminal in pipeline shape, not necessarily
“materialize the entire input.”

## Materialization and eager operations

There is no dedicated materializer interface or eager ordering wrapper in the
current source tree. Operations such as `reverse()` still buffer internally
while implementing `IteratorOperation` and returning an iterable. Sorting is
not currently exposed by `LazyIterator`.

Some operations perform similar buffering internally, but they still implement
`IteratorOperation` and return iterables. That does not make them consumers or
instances of a separate materializer abstraction: it describes how they
produce their output, while their interface describes how they participate in
the pipeline.

## Design and planning context

The design prioritizes avoiding unnecessary intermediate arrays, not raw speed
or exact compatibility with every `array_*` edge case. Native PHP array
functions remain useful as behavioral references in tests; buffering should
be explicit where it is necessary to preserve output semantics. See the
[design philosophy](../philosophy.md) for the broader trade-offs.

The roadmap prioritizes clear iterable behavior and explicit memory trade-offs.
Some callback-comparator variants, such as `diff_ukey()` and
`intersect_uassoc()`, remain possible additions once their callback semantics
are clearly specified.
