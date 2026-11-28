<?php

require_once __DIR__ . '/../src/vendor/autoload.php';

use Iterators\LazyIterator;

class DummyPoint
{
    public function __construct(
        public readonly int $i
    ) {}
}

function benchmark(callable $operation, array $items): array
{
    $startMemory = memory_get_usage();
    memory_reset_peak_usage();
    $startTime = microtime(true);

    $result = $operation($items);

    $elapsed = microtime(true) - $startTime;
    $peakMemory = memory_get_peak_usage() - $startMemory;
    unset($result);

    return [$elapsed, $peakMemory];
}

function median(array $measurements): float
{
    sort($measurements);
    $middle = intdiv(count($measurements), 2);

    return count($measurements) % 2 === 0
        ? ($measurements[$middle - 1] + $measurements[$middle]) / 2
        : $measurements[$middle];
}

$dataSetSize = 1_000_000;
$largeDataSet = [];
for ($i = 1; $i <= $dataSetSize; $i++) {
    $largeDataSet[] = new DummyPoint($i);
}

$filter = static fn (DummyPoint $value): bool => $value->i % 100 === 0;
$map = static fn (DummyPoint $value): int => $value->i * 2;

$oldWay = static fn (array $items): array => array_map(
    $map,
    array_filter($items, $filter)
);

$lazyWay = static fn (array $items): array => LazyIterator::from($items)
    ->filter($filter)
    ->map($map)
    ->toArray();

$expected = $oldWay($largeDataSet);
$actual = $lazyWay($largeDataSet);
if ($expected !== $actual) {
    throw new LogicException('The eager and lazy implementations returned different results.');
}
$resultCount = count($expected);
unset($expected, $actual);

$iterations = 10;
$oldTimes = [];
$lazyTimes = [];
$oldPeakMemory = [];
$lazyPeakMemory = [];

$oldWay($largeDataSet);
$lazyWay($largeDataSet);
for ($i = 0; $i < $iterations; $i++) {
    $measurements = $i % 2 === 0
        ? [
            'old' => benchmark($oldWay, $largeDataSet),
            'lazy' => benchmark($lazyWay, $largeDataSet),
        ]
        : [
            'lazy' => benchmark($lazyWay, $largeDataSet),
            'old' => benchmark($oldWay, $largeDataSet),
        ];

    $oldTimes[] = $measurements['old'][0];
    $oldPeakMemory[] = $measurements['old'][1];
    $lazyTimes[] = $measurements['lazy'][0];
    $lazyPeakMemory[] = $measurements['lazy'][1];
}

printf("Input items: %d\n", $dataSetSize);
printf("Output items: %d\n", $resultCount);
printf("Median time (%d runs): %.6f seconds\n", $iterations, median($oldTimes));
printf("Median lazy time (%d runs): %.6f seconds\n", $iterations, median($lazyTimes));
printf("Median eager peak additional memory: %d bytes\n", (int) median($oldPeakMemory));
printf("Median lazy peak additional memory: %d bytes\n", (int) median($lazyPeakMemory));
