<?php

namespace Iterators\Tests\Unit\Consumers;

use Iterators\LazyIterator;
use PHPUnit\Framework\TestCase;

final class KeySearchConsumerTest extends TestCase
{
    public function testReturnsFirstMatchingKeyUsingLooseComparisonByDefault(): void
    {
        $items = ['first' => '1', 0 => 2, 'last' => 1];

        self::assertSame(
            \array_search(1, $items),
            LazyIterator::from($items)->key_search(1),
        );
    }

    public function testSupportsStrictSearchAndNamedArguments(): void
    {
        $items = ['loose-match' => '1', 'strict-match' => 1];

        self::assertSame(
            'strict-match',
            LazyIterator::from($items)->key_search(needle: 1, strict: true),
        );
    }

    public function testReturnsFalseWhenNeedleIsAbsentOrSourceEmpty(): void
    {
        self::assertFalse(LazyIterator::from(['a' => 1])->key_search(2));
        self::assertFalse(LazyIterator::from([])->key_search(2));
    }

    public function testStopsWhenFirstMatchIsFound(): void
    {
        $read = 0;
        $source = static function () use (&$read): \Generator {
            $read++;
            yield 'first' => 1;
            $read++;
            yield 'match' => 2;
            $read++;
            yield 'unread' => 2;
        };

        self::assertSame('match', LazyIterator::from($source())->key_search(2, true));
        self::assertSame(2, $read);
    }

    public function testReturnsIntegerKeyZeroWithoutConfusingItWithFailure(): void
    {
        self::assertSame(0, LazyIterator::from([5 => 'first', 0 => 'match'])->key_search('match', true));
    }
}
