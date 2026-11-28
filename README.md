# Iterators

A small PHP library for applying familiar array-style operations to any `iterable`— including generators and traversables — as a readable, lazy pipeline.

Use it when you want to transform values without first building an array at every step. It is not a drop-in replacement for PHP's `array_*` functions: operations that need the complete input may buffer it, and native array functions may be faster when your data is already an array.

## Requirements

- PHP 8.3+
- Composer

## Installation

```bash
composer install
```

## Basic usage

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use Iterators\LazyIterator;

$numbers = LazyIterator::from([1, 2, 3, 4, 5])
    ->filter(fn (int $number): bool => $number % 2 === 0)
    ->map(fn (int $number): int => $number * $number);

foreach ($numbers as $number) {
    echo $number, PHP_EOL;
}
// 4
// 16
```

Transformations are lazy: callbacks run when the result is iterated. Use `toArray()` when you need an array, or finish a pipeline with a consumer such as `sum()`:

```php
$total = LazyIterator::from([1, 2, 3])
    ->map(fn (int $number): int => $number * 2)
    ->sum();
// 12
```

See the [design philosophy](docs/philosophy.md) for the trade-offs behind laziness, buffering, and the fluent API.

## Get started

- **Requirements:** PHP 8.2+ and Composer.
- **Install the library in an application:** `composer require bvanfleet/iterators`
- **Explore the API:** operations and consumers are listed in the
  [source](src/). The API is experimental; check method behavior and current
  limitations before relying on array-function edge cases.

## Contributing

Contributions are welcome. To get started:

1. Fork and clone the repository.
2. Install the development dependencies with `composer install`.
3. Make a focused change. Implementations live in `src/`, with focused test
   classes in `tests/Unit/` (for example, run
   `vendor/bin/phpunit tests/Unit/Operations/SliceOperationTest.php` for slice behavior).
4. Run the test suite:

   ```bash
   composer run-script test
   ```

5. Add or update tests for behavior changes, then open a pull request describing
   the change and test results.

The test suite uses PHPUnit. The project is still evolving, so small changes that keep behavior clear and covered by tests are especially helpful.
