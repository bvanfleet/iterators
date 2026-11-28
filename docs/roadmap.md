---
title: Iterator library roadmap
---

## Scope

This inventory covers PHP's `array_*` functions available in PHP 8.2. It does
not include similarly named functions without the `array_` prefix, aliases,
language constructs, or functions added after PHP 8.2.

The lists distinguish a library operation, which returns another iterable,
from a consumer, which ends the pipeline and returns a result. “Implemented”
means the library has a corresponding fluent method; it does not promise
complete native-function parity in every edge case.

## Operations

### Implemented

| PHP function | Iterator method |
| ------------ | --------------- |
| `array_chunk` | `chunk()` |
| `array_column` | `column()` |
| `array_combine` | `combine()` |
| `array_diff` | `diff()` |
| `array_diff_assoc` | `diff_assoc()` |
| `array_diff_key` | `diff_key()` |
| `array_filter` | `filter()` |
| `array_flip` | `flip()` |
| `array_intersect` | `intersect()` |
| `array_intersect_assoc` | `intersect_assoc()` |
| `array_intersect_key` | `intersect_key()` |
| `array_intersect_ukey` | `intersect_ukey()` |
| `array_keys` | `keys()` |
| `array_map` | `map()` |
| `array_merge` | `merge()` |
| `array_pad` | `pad()` |
| `array_push` | `push()` |
| `array_replace` | `replace()` |
| `array_replace_recursive` | `replace_recursive()` |
| `array_reverse` | `reverse()` |
| `array_slice` | `slice()` |
| `array_unique` | `unique()` |
| `array_udiff` | `udiff()` |
| `array_values` | `values()` |

These operations are implemented in the library rather than delegated to PHP's corresponding array functions. `replace()` and `push()` stream their output; `chunk()`, `column()`, `diff*()`, and `intersect*()` can process the source as they iterate. For difference and intersection methods, the source may be any iterable, but comparison arguments must be arrays; the implementation scans those arrays while streaming the source. `udiff()` and `intersect_ukey()` use the supplied comparator to check source values or keys against those arrays. `slice()` streams for nonnegative offsets and lengths, but buffers for negative offsets or lengths because those depend on the source end. `combine()`, `flip()`, `merge()`, `replace_recursive()`, and `pad()` need a materialized source or equivalent full-source state in their current implementations. `unique()` retains state proportional to distinct candidates, as exact deduplication requires. PHP's built-ins remain useful as behavioral references in tests.

### Not implemented

These functions return or mutate arrays, but do not currently have an
iterator-operation counterpart:

| PHP function | Why it is not currently represented |
| ------------ | ----------------------------------- |
| `array_change_key_case` | Key transformation |
| `array_diff_uassoc` | Difference using a callback for key comparison |
| `array_diff_ukey` | Difference using a callback for key comparison |
| `array_fill` | Creates an array without a source iterable |
| `array_fill_keys` | Creates an array from keys without a source iterable |
| `array_intersect_uassoc` | Intersection using a callback for key comparison |
| `array_merge_recursive` | Recursive merge |
| `array_multisort` | Sorts and reorders one or more arrays |
| `array_pop` | Removes and returns the last source value |
| `array_shift` | Removes and returns the first source value |
| `array_splice` | Removes and replaces a portion of the source |
| `array_udiff_assoc` | Difference using a callback for value comparison |
| `array_udiff_uassoc` | Difference using callbacks for value and key comparison |
| `array_uintersect` | Intersection using a callback for value comparison |
| `array_uintersect_assoc` | Intersection using a callback for value comparison |
| `array_uintersect_uassoc` | Intersection using callbacks for value and key comparison |
| `array_unshift` | Mutates the source by prepending values |

Other callback-comparator variants remain unimplemented; they would add custom
value and/or key comparison to the existing operations. Supporting arbitrary
iterables as comparison arguments is also not currently implemented: those
arguments must be arrays today. Mutating functions need an explicit API
decision because iterators may be generators or other non-array sources. Array
constructors such as `array_fill` and `array_fill_keys` do not naturally
operate on an existing pipeline.

`array_key_exists` is deferred until the library has a clear replay/cache
strategy for one-shot sources. Callers who need to check a key and then reuse
the data should materialize it explicitly and continue using the resulting
array, accepting that this removes the memory benefit for that data.

`array_walk` and `array_walk_recursive` are deferred until the API's mutation
semantics are decided for arrays versus other iterable sources.

## Consumers

### Implemented

| PHP function | Iterator method |
| ------------ | --------------- |
| `array_count_values` | `count_values()` |
| `array_key_first` | `key_first()` |
| `array_key_last` | `key_last()` |
| `array_reduce` | `reduce()` |
| `array_search` | `key_search()` |
| `array_sum` | `sum()` |

`count_values()` emits PHP's warning for unsupported value types and skips
those values.

### Not implemented

These inspect or consume the source without returning a transformed iterable:

| PHP function | Result or behavior |
| ------------ | ------------------ |
| `array_is_list` | Whether keys form a list |
| `array_key_exists` | **Deferred:** checking may consume a one-shot iterable, and replaying it would require an explicit cache/replay strategy. |
| `array_product` | Product of values |
| `array_rand` | Random key or keys |
| `array_walk` | **Deferred:** native behavior mutates array values by reference, which needs an explicit API decision for arbitrary iterables. |
| `array_walk_recursive` | **Deferred:** native behavior mutates nested array values by reference, which needs an explicit API decision for arbitrary iterables. |

## Known compatibility gaps

- `map()` supports multiple input arrays, but for a single source it preserves keys and passes both value and key to the callback; native `array_map()` passes only the value to a single-array callback.
- `filter()` now follows PHP's `TypeError` behavior for invalid callbacks and native mode selection, but exact error messages and every invalid-argument edge case are not guaranteed.
- `reverse()` buffers its input; its default key behavior now matches `array_reverse()`.
- `unique()` uses indexed lookups for scalar, object, and resource candidates, but retains state proportional to distinct candidates; array candidates use strict comparisons against prior array candidates.
- Consumers such as `sum()`, `reduce()`, `key_first()`, `key_last()`,
  `key_search()`, and `count_values()` are terminal actions, not lazy
  transformations. Their memory use differs: `count_values()` builds a result
  map, while the scalar consumers retain only their current result or
  accumulator.

## PHP version note

This is a PHP 8.2 baseline. Later additions such as `array_all()`,
`array_any()`, `array_find()`, `array_find_key()`, `array_first()`, and
`array_last()` are intentionally not included. Consult the [PHP array
functions reference](https://www.php.net/manual/en/ref.array.php) when updating
this inventory for a newer baseline.

## Recommended direction

1. Keep the distinction between operations that yield another iterable and
   terminal consumers.
2. Prefer operations that preserve useful iterator behavior; document when
   matching a native function requires buffering or has semantic limitations.
3. Consider the remaining callback-comparator difference and intersection
   variants as incremental additions.
4. Add consumers only when their terminal return shape and source-consumption
   behavior are clear.
