---
title: Execution Plans
summary: A v2 design exploration for collecting iterator operations into an execution plan that can be optimized before evaluation.
status: draft
---

> **Note:** This proposal is for a future v2 branch, and does not describe the current implementation or commit the project to a particular API.

## Motivation: make the plan the foundation

The current `LazyIterator` dispatches each fluent operation immediately. An operation receives the previous wrapper's source and returns an iterable; the next `LazyIterator` then stores that iterable as its source. With generator-based operations, this builds a nested chain of iterable-producing steps. Evaluation remains deferred until iteration, but the structure is already committed before `getIterator()` or `toArray()` is called.

For short pipelines, this simple design may be entirely adequate. For longer pipelines, the nesting makes it harder to inspect the whole sequence and identify opportunities to combine work before execution. The concern is not that a streaming chain necessarily retains the entire dataset: with a bounded source and callbacks that do not retain values, `Source -> Filter -> Map -> GetIterator` can process records one at a time. Rather, each operation layer adds library-managed execution structure that values pass through.

The proposed foundation for v2 is to store a **flat, ordered execution plan** instead of wrapping the preceding action at each fluent call. Each call appends an operation description and its arguments to the plan. This makes the whole pipeline available for inspection and optimization before evaluation begins. Later optimizations—such as fusing repeated maps and filters, or organizing streaming stages around materialization boundaries—depend on having this explicit plan.

Flattening the *description* is not by itself a performance optimization. If the plan is later executed by simply rebuilding the same nested generator chain, the execution overhead remains. The plan is the foundation that enables an optimizer and an execution strategy to avoid unnecessary generator boundaries, intermediate wrappers, and other library-managed work. The goal is to reduce avoidable overhead in the library's own execution structure while preserving the pipeline's behavior.

The library cannot control the source's cost or size, the work performed by user-defined callbacks, or the storage required by an operation that needs the complete input. The optimization target is the way the library handles the supplied source and callbacks: avoid unnecessary nesting, generator resumption, and intermediate allocations where compatible steps can be consolidated. The expected benefit is lower library-side overhead, not a guarantee of lower total runtime or constant memory for every pipeline. These benefits are hypotheses until benchmarked against the current implementation.

## Collecting a flat plan

Instead of immediately wrapping the current iterable in another operation, the v2 design could record each operation and its arguments in declaration order. For example:

```php
LazyIterator::from($events)
    ->filter(fn ($event) => $event->date > $today)
    ->map(fn ($event) => [$event->name, $event->city])
    ->toArray();
```

The chain could be represented conceptually as:

```text
Source($events)
  -> Filter(predicate)
  -> Map(mapper)
  -> ToArray
```

The plan should hold operation descriptions and callbacks, not generators that have already been created. Appending a step should not read the source or run its callbacks. Evaluation would begin only when a terminal action such as iteration or `toArray()` requests results. A flat plan makes the library's work visible to its own optimizer; it does not inspect, simplify, or make assumptions about what the source or callbacks do.

## Plan preparation and `compile()`

Plan construction and plan optimization are separate costs. Appending a step to a flat array should be inexpensive, while analyzing and rewriting a large plan—or preparing a specialized executor—could add work before any source values are processed. Preparation should target avoidable library overhead, not attempt to predict or optimize the cost of arbitrary callbacks or source access.

One possibility is an explicit `compile()` method that prepares an optimized execution plan without consuming the source. It could be useful when the plan has substantial opportunities to consolidate library-managed steps, is reused, or is expected to process enough records for preparation costs to be recovered. The exact meaning of “compile” needs definition: it might normalize and fuse operation descriptions, build execution segments, generate an executor, or some combination of these. It should not imply that input data has been read or materialized.

Alternatively, evaluation could choose a preparation strategy automatically: execute very short plans with a simple path and spend optimization effort only when the plan has enough steps or fusion opportunities to justify it. This avoids requiring users to understand an optimization API, but makes the selection policy part of the implementation.

The threshold should not be based only on step count or the number of materialization boundaries. A long plan may have no safe fusion opportunity; a short plan may process a very large source; and a compiled plan may be reused. The trade-off depends on preparation cost, the plan's consolidation opportunities, and reuse. Source size may be unknown without consuming a one-shot iterable, so the optimizer should not traverse the source just to choose an execution strategy. In particular, a large source alone does not mean a streaming plan needs fusion to avoid dataset-sized memory use; it may make any per-record overhead more consequential, which benchmarks can measure.

An explicit `compile()` also raises API questions: Is it a mutating operation or does it return a compiled copy? Is compilation idempotent? Can more operations be appended afterward, and if so, does that invalidate the compiled form? These choices should be measured and resolved before making `compile()` part of the public API.

## Fusing compatible operations

### Consecutive maps

For:

```php
LazyIterator::from($orders)
    ->map($a)
    ->map($b)
    ->map($c);
```

The plan contains three map steps. Since the current `map()` passes both the value and key to each callback and preserves the key, a fused mapper must retain that behavior and call order. Conceptually, its callback is:

```php
fn ($value, $key) => $c($b($a($value, $key), $key), $key)
```

This could replace three generator-based map stages with one stage, reducing library-managed generator and dispatch work for each record. It does not reduce the work performed by `$a`, `$b`, or `$c`. Fusion must not change which key each callback receives, when callbacks run, or how exceptions and side effects are observed.

### Consecutive filters

For:

```php
LazyIterator::from($clients)
    ->filter($a)
    ->filter($b)
    ->filter($c);
```

The filters can be combined into one predicate, conceptually:

```php
fn ($value, $key) =>
    $a($value, $key)
    && $b($value, $key)
    && $c($value, $key)
```

The actual callback arguments depend on each filter's mode. Fusion is safe only if it preserves those modes and the original short-circuit order: `$b` runs only when `$a` accepts the item, and `$c` only when both earlier predicates accept it. It must also preserve key handling and behavior when a callback has side effects or throws. The benefit is fewer library execution stages around the predicates, not fewer predicate calls than the original pipeline requires.

Fusion should initially be limited to well-understood adjacent operations. Operations should not be reordered merely because a different order appears faster: map and filter order, for example, can change both results and callback effects.

## Execution segments and materialization boundaries

Some operations can stream values onward; others need to inspect or retain the whole input before producing their output. A whole-input operation such as sorting is a natural boundary between streaming segments. The plan can make those boundaries explicit and help avoid unnecessary wrappers or intermediate representations around them, but it cannot remove storage required by the operation's semantics:

```php
LazyIterator::from($employees)
    ->filter($filterByDept)
    ->map($projectEmployee)
    ->sort($sortByDept) // Illustrative future API; not in current LazyIterator
    ->filter($filterBySalary)
    ->filter($filterByRegion)
    ->slice(0, 10)
    ->toArray();
```

The plan could be divided conceptually as follows:

```text
Streaming segment:
    Filter(department) -> Map(project)

Materialization boundary:
    Sort(department)

Streaming segment:
    Filter(salary) -> Filter(region) -> Slice(0, 10)

Terminal action:
    ToArray
```

The first segment can yield values into the sort, but the sort must consume that segment's complete output before it can produce sorted results. The second segment can then process the sorted data. This boundary necessarily requires storage proportional to the data being sorted; grouping operations into segments does not remove that cost. The plan's contribution is to manage the transitions and surrounding streaming work efficiently, not to promise that the entire pipeline has constant memory.

A materializer and a consumer have different roles here. A materializer produces data that later operations can continue to process, while a consumer returns a final result and ends the pipeline. `toArray()` is a terminal materialization of the final result; it is not an intermediate sort step. Consumers such as `sum()` likewise end the pipeline and cannot be followed by another iterator operation unless a distinct API is designed for that purpose.

The current repository does not have a materializer interface or a `sort()` method on `LazyIterator`. `OrderedIterator` eagerly stores its source and supports sorting separately. The example above describes a possible v2 pipeline, not existing behavior; whether sorting should join that fluent API is an open API-design question.

## Correctness constraints

Any optimizer must preserve observable behavior, not just final values for pure callbacks. Important constraints include:

- Operation order, callback argument shape, key preservation, and key renumbering.
- Callback call count and order, short-circuit behavior, side effects, and exception timing.
- Streaming and early-termination behavior. For example, a consumer that stops after finding a match should not force unrelated later source values to be read.
- Source ownership and replayability. A generator is generally one-shot, and building a plan must not consume it.
- Buffering boundaries and memory use. Fusion must not accidentally turn a streaming pipeline into one that retains the full source, nor obscure storage that an operation inherently requires.

These constraints mean optimization should be conservative. It may be necessary to treat some custom callbacks or operations as barriers if their semantics cannot be preserved confidently. A plan representation makes those barriers visible; the executor still needs to respect them. The optimizer should reason about operation structure and declared behavior rather than presume it can improve arbitrary user code.

## Questions to resolve before implementation

1. **Plan representation:** What information does each step store: operation class, arguments, execution traits, or an explicit indication of whether it streams, buffers, or terminates?
2. **Execution model:** Should the plan be interpreted by a runner, compiled into fused generator segments, or use a hybrid? Recording steps is the foundation, but the execution strategy determines whether nesting is actually reduced.
3. **Preparation policy:** Is `compile()` an explicit user API, an internal phase invoked automatically at evaluation, or both? How should a simple plan avoid unnecessary preparation, and how should a compiled plan be cached or invalidated?
4. **Optimization scope:** Which adjacent operations are safe and valuable to fuse initially? Map-map and filter-filter are candidates, but key modes and callback effects need explicit rules.
5. **Materializer API:** Should operations such as sorting be fluent methods on `LazyIterator`, or remain a separate eager API such as `OrderedIterator`? How should an intermediate materializer return data to the remaining plan?
6. **Evaluation and reuse:** Does each iteration execute the plan again, and what happens when its source is one-shot? Must building or inspecting a plan remain side-effect free?
7. **Optimization evidence:** Which representative pipelines and data sources should be benchmarked? Measure elapsed time and peak memory against both the current implementation and appropriate native-array baselines. Include plan-construction and compilation time, and distinguish one-off from reused plans. Separate library-side overhead from source and callback costs as far as practical; test streaming pipelines with large sources as well as plans with repeated operations and materialization boundaries.

## Suggested validation approach

Before choosing an execution model, benchmark short and long pipelines with arrays and generators, including a large streaming case such as `Source -> Filter -> Map -> GetIterator`, repeated compatible operations, and a materializing operation. Measure plan construction, any compile/preparation step, and execution separately; compare one-off use with reuse where supported. Where possible, vary source-access and callback costs to distinguish them from library overhead. Keep result-parity tests alongside performance measurements, including tests for keys, callback order and count, exceptions, and early termination. Adopt consolidation only where it repeatably reduces library-side overhead without changing documented semantics or adding avoidable memory use; report any necessary materialization cost separately.
