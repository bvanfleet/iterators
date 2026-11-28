<?php

namespace Iterators\Tests\Unit\Consumers;

use Iterators\LazyIterator;
use PHPUnit\Framework\TestCase;

final class KeyFirstConsumerTest extends TestCase
{
    public function testReturnsFirstKeyFromArrayAndGenerator(): void
    {
        self::assertSame('first', LazyIterator::from(['first' => 1, 'last' => 2])->key_first());
        self::assertSame(7, LazyIterator::from((static function (): \Generator {
            yield 7 => 'value';
            yield 9 => 'other';
        })())->key_first());
    }

    public function testReturnsNullForEmptyIterable(): void
    {
        self::assertNull(LazyIterator::from([])->key_first());
    }

    public function testStopsAfterFirstElement(): void
    {
        $read = 0;
        $source = static function () use (&$read): \Generator {
            $read++;
            yield 'first' => 1;
            $read++;
            yield 'second' => 2;
        };

        self::assertSame('first', LazyIterator::from($source())->key_first());
        self::assertSame(1, $read);
    }
}
