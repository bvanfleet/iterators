<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class ReplaceRecursiveOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $result = [];
        foreach ($items as $key => $value) {
            $result[$key] = $value;
        }

        $argumentNumber = 2;
        foreach ($args as $replacement) {
            if (! is_array($replacement)) {
                throw new \TypeError(sprintf(
                    'array_replace_recursive(): Argument #%d must be of type array, %s given',
                    $argumentNumber,
                    get_debug_type($replacement),
                ));
            }
            $result = self::replace($result, $replacement);
            $argumentNumber++;
        }

        yield from $result;
    }

    /**
     * @param array<array-key, mixed> $items
     * @param array<array-key, mixed> $replacement
     * @return array<array-key, mixed>
     */
    private static function replace(array $items, array $replacement): array
    {
        foreach ($replacement as $key => $value) {
            if (isset($items[$key]) && is_array($items[$key]) && is_array($value)) {
                $items[$key] = self::replace($items[$key], $value);
            } else {
                $items[$key] = $value;
            }
        }

        return $items;
    }
}
