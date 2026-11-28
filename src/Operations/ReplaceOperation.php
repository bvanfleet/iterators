<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class ReplaceOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $replacements = [];

        $argumentNumber = 2;
        foreach ($args as $replacement) {
            if (! is_array($replacement)) {
                throw new \TypeError(sprintf(
                    'array_replace(): Argument #%d must be of type array, %s given',
                    $argumentNumber,
                    get_debug_type($replacement),
                ));
            }

            foreach ($replacement as $key => $value) {
                $replacements[$key] = $value;
            }

            $argumentNumber++;
        }

        $unmatchedReplacements = $replacements;

        foreach ($items as $key => $value) {
            $hasReplacement = false;
            $replacementValue = null;
            foreach ($replacements as $replacementKey => $candidate) {
                if ($replacementKey !== $key) {
                    continue;
                }
                $hasReplacement = true;
                $replacementValue = $candidate;
                break;
            }

            if ($hasReplacement) {
                unset($unmatchedReplacements[$key]);
                yield $key => $replacementValue;
                continue;
            }

            yield $key => $value;
        }

        yield from $unmatchedReplacements;
    }
}
