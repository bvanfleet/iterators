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
| `array_values` | `values()` |

These operations are implemented in the library rather than delegated to PHP's
corresponding array functions. `replace()` and `push()` stream their output;
`chunk()`, `column()`, `diff*()`, and `intersect*()` can process the source as
they iterate. `slice()` streams for nonnegative offsets and lengths, but
buffers for negative offsets or lengths because those depend on the source end.
`combine()`, `flip()`, `merge()`, `replace_recursive()`, and `pad()` need a
materialized source or equivalent full-source state to preserve their output
behavior. PHP's built-ins remain useful as behavioral references in tests.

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
| `array_intersect_ukey` | Intersection using a callback for key comparison |
| `array_merge_recursive` | Recursive merge |
| `array_multisort` | Sorts and reorders one or more arrays |
| `array_pop` | Removes and returns the last source value |
| `array_shift` | Removes and returns the first source value |
| `array_splice` | Removes and replaces a portion of the source |
| `array_udiff` | Difference using a callback for value comparison |
| `array_udiff_assoc` | Difference using a callback for value comparison |
| `array_udiff_uassoc` | Difference using callbacks for value and key comparison |
| `array_uintersect` | Intersection using a callback for value comparison |
| `array_uintersect_assoc` | Intersection using a callback for value comparison |
| `array_uintersect_uassoc` | Intersection using callbacks for value and key comparison |
| `array_unshift` | Mutates the source by prepending values |

Callback-comparator variants can be considered alongside the existing
difference and intersection operations. Mutating functions need an explicit
API decision because iterators may be generators or other non-array sources.
Array constructors such as `array_fill` and `array_fill_keys` do not naturally
operate on an existing pipeline.

## Consumers

### Implemented

| PHP function | Iterator method |
| ------------ | --------------- |
| `array_count_values` | `count_values()` |
| `array_sum` | `sum()` |

`count_values()` emits PHP's warning for unsupported value types and skips
those values.

### Not implemented

These inspect or consume the source without returning a transformed iterable:

| PHP function | Result or behavior |
| ------------ | ------------------ |
| `array_is_list` | Whether keys form a list |
| `array_key_exists` | Whether a key exists |
| `array_key_first` | First key |
| `array_key_last` | Last key |
| `array_product` | Product of values |
| `array_rand` | Random key or keys |
| `array_reduce` | Callback-reduced result |
| `array_search` | Key of a matching value |
| `array_walk` | Applies a callback for side effects |
| `array_walk_recursive` | Recursively applies a callback for side effects |

## Known compatibility gaps

- `map()` accepts one source and preserves its keys; it does not implement
  `array_map()`'s multiple-array behavior.
- `filter()` does not reproduce PHP's exact warning and error behavior for
  every invalid input.
- `reverse()` buffers its input, and its iterator method's defaults are not a
  promise of identical defaults to `array_reverse()`.
- `unique()` retains previously seen values or selector results in memory.
- `sum()` and `count_values()` are terminal consumers, not lazy operations.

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
3. Consider comparator-based difference and intersection operations as
   incremental additions.
4. Add consumers such as `array_reduce()` or key/value queries only when their
   terminal return shape is clear.
