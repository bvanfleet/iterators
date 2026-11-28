<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class PushOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $nextNumericKey = 0;
        $hasIntegerKey = false;
        $canAppend = true;

        foreach ($items as $key => $value) {
            if (is_int($key)) {
                if (! $hasIntegerKey && PHP_VERSION_ID >= 80300) {
                    $nextNumericKey = $key;
                    $hasIntegerKey = true;
                }

                if ($key >= $nextNumericKey) {
                    if ($key === PHP_INT_MAX) {
                        $canAppend = false;
                    } else {
                        $nextNumericKey = $key + 1;
                    }
                }
            }

            yield $key => $value;
        }

        foreach ($args as $value) {
            if (! $canAppend) {
                throw new \Error('Cannot add element to the array as the next element is already occupied');
            }

            yield $nextNumericKey => $value;

            if ($nextNumericKey === PHP_INT_MAX) {
                $canAppend = false;
            } else {
                $nextNumericKey++;
            }
        }
    }
}