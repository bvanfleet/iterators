<?php

namespace Iterators\Operations;

use Iterators\IteratorOperation;

final class UniqueOperation implements IteratorOperation
{
    public function __invoke(iterable $items, mixed ...$args): iterable
    {
        $keySelector = $args[0] ?? null;

        if ($keySelector !== null && ! is_callable($keySelector)) {
            throw new \InvalidArgumentException('A valid key selector must be provided.');
        }

        $seenScalars = [];
        $seenObjects = new \SplObjectStorage();
        $seenResources = [];
        $seenArrays = [];

        foreach ($items as $key => $value) {
            $candidate = $keySelector
                ? $keySelector($value, $key)
                : $value;

            if (is_object($candidate)) {
                if ($seenObjects->offsetExists($candidate)) {
                    continue;
                }

                $seenObjects->offsetSet($candidate, true);
            } elseif (is_resource($candidate)) {
                $resourceId = get_resource_id($candidate);
                if (array_key_exists($resourceId, $seenResources)) {
                    continue;
                }

                $seenResources[$resourceId] = $candidate;
            } elseif (is_array($candidate)) {
                foreach ($seenArrays as $previous) {
                    if ($previous === $candidate) {
                        continue 2;
                    }
                }

                $seenArrays[] = $candidate;
            } else {
                $candidateKey = self::scalarKey($candidate);
                if ($candidateKey !== null) {
                    if (array_key_exists($candidateKey, $seenScalars)) {
                        continue;
                    }

                    $seenScalars[$candidateKey] = true;
                }
            }

            yield $key => $value;
        }
    }

    private static function scalarKey(mixed $candidate): ?string
    {
        if (is_float($candidate)) {
            if (is_nan($candidate)) {
                return null;
            }

            return $candidate == 0.0
                ? 'f:0'
                : 'f:' . bin2hex(pack('d', $candidate));
        }

        return match (true) {
            is_int($candidate) => 'i:' . $candidate,
            is_string($candidate) => 's:' . $candidate,
            is_bool($candidate) => 'b:' . (int) $candidate,
            $candidate === null => 'n:',
            default => null,
        };
    }
}
