<?php

declare(strict_types=1);

namespace parallelogram\cache\support;

/**
 * `array_any()` for PHP 8.3, which doesn't have it.
 *
 * @internal
 */
final class Lists
{
    /**
     * Whether the test holds for any item, called with the value and key.
     *
     * @template K of array-key
     * @template V
     *
     * @param array<K, V>                  $items
     * @param callable(V, K): bool $test
     */
    public static function any(array $items, callable $test): bool
    {
        foreach ($items as $key => $value) {
            if ($test($value, $key)) {
                return true;
            }
        }

        return false;
    }
}
