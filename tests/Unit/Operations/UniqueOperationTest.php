<?php

namespace Iterators\Tests\Unit\Operations;

use Iterators\LazyIterator;
use PHPUnit\Framework\TestCase;

final class UniqueOperationTest extends TestCase
{
    public function testUniqueKeepsStrictlyDistinctScalarTypes(): void
    {
        self::assertSame(
            [0 => 1, 1 => '1', 2 => true, 3 => 1.0, 5 => null, 7 => 'value'],
            LazyIterator::from([1, '1', true, 1.0, 1, null, null, 'value', 'value'])
                ->unique()
                ->toArray(),
        );
    }

    public function testUniqueHandlesFloatZeroAndNanLikeStrictComparison(): void
    {
        $nan = NAN;

        $result = LazyIterator::from([0.0, -0.0, $nan, $nan])->unique()->toArray();

        self::assertSame([0, 2, 3], array_keys($result));
        self::assertSame(0.0, $result[0]);
        self::assertTrue(is_nan($result[2]));
        self::assertTrue(is_nan($result[3]));
    }

    public function testUniqueUsesIdentityForObjectsAndStrictComparisonForArrays(): void
    {
        $object = new \stdClass();
        $values = [
            'object-1' => $object,
            'object-2' => $object,
            'object-3' => new \stdClass(),
            'array-1' => ['id' => 1],
            'array-2' => ['id' => 1],
        ];

        self::assertSame(
            [
                'object-1' => $object,
                'object-3' => $values['object-3'],
                'array-1' => ['id' => 1],
            ],
            LazyIterator::from($values)->unique()->toArray(),
        );
    }

    public function testUniqueSupportsSelectorsAndGeneratorSources(): void
    {
        $source = static function (): \Generator {
            yield 'first' => ['id' => 1];
            yield 'second' => ['id' => 2];
            yield 'duplicate' => ['id' => 1];
        };

        self::assertSame(
            ['first' => ['id' => 1], 'second' => ['id' => 2]],
            LazyIterator::from($source())
                ->unique(static fn (array $value): int => $value['id'])
                ->toArray(),
        );
    }
}
