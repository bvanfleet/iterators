<?php

namespace Iterators\Tests\Unit\Consumers;

use Iterators\LazyIterator;
use PHPUnit\Framework\TestCase;

final class KeyLastConsumerTest extends TestCase
{
    public function testReturnsLastKeyFromArrayAndGenerator(): void
    {
        self::assertSame('last', LazyIterator::from(['first' => 1, 'last' => 2])->key_last());
        self::assertSame(9, LazyIterator::from((static function (): \Generator {
            yield 7 => 'value';
            yield 9 => 'other';
        })())->key_last());
    }

    public function testReturnsNullForEmptyIterable(): void
    {
        self::assertNull(LazyIterator::from([])->key_last());
    }

    public function testConsumesEntireSource(): void
    {
        $read = 0;
        $source = static function () use (&$read): \Generator {
            $read++;
            yield 'first' => 1;
            $read++;
            yield 'last' => 2;
        };

        self::assertSame('last', LazyIterator::from($source())->key_last());
        self::assertSame(2, $read);
    }
}
