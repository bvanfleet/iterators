<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class ColumnOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $columnKey = $args['column_key'] ?? $args[0] ?? null;
        $indexKey = $args['index_key'] ?? $args[1] ?? null;

        foreach ($items as $row) {
            $fields = is_array($row)
                ? $row
                : (is_object($row) ? get_object_vars($row) : []);

            if ($columnKey === null) {
                $column = $row;
            } else {
                if (! self::hasKey($fields, $columnKey)) {
                    continue;
                }

                $column = self::valueForKey($fields, $columnKey);
            }

            if ($indexKey === null) {
                yield $column;
                continue;
            }

            if (self::hasKey($fields, $indexKey)) {
                yield self::valueForKey($fields, $indexKey) => $column;
            } else {
                yield $column;
            }
        }
    }

    /** @param array<array-key, mixed> $fields */
    private static function hasKey(array $fields, mixed $key): bool
    {
        foreach ($fields as $fieldKey => $_) {
            if ($fieldKey === $key
                || (is_string($fieldKey) && is_int($key) && $fieldKey === (string) $key)
                || (is_int($fieldKey) && is_string($key) && (string) $fieldKey === $key)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<array-key, mixed> $fields */
    private static function valueForKey(array $fields, mixed $key): mixed
    {
        foreach ($fields as $fieldKey => $value) {
            if ($fieldKey === $key
                || (is_string($fieldKey) && is_int($key) && $fieldKey === (string) $key)
                || (is_int($fieldKey) && is_string($key) && (string) $fieldKey === $key)) {
                return $value;
            }
        }

        return null;
    }
}
