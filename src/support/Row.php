<?php

declare(strict_types=1);

namespace parallelogram\cache\support;

use function array_key_exists;
use function is_int;
use function is_numeric;
use function is_string;

/**
 * Typed reads from loosely typed rows (database rows, settings arrays).
 *
 * @internal
 */
final class Row
{
    /**
     * @param array<array-key, mixed> $row
     */
    public static function int(array $row, string $key): int
    {
        return array_key_exists($key, $row) && (is_int($row[$key]) || is_numeric($row[$key])) ? (int) $row[$key] : 0;
    }

    /**
     * @param array<array-key, mixed> $row
     */
    public static function string(array $row, string $key): string
    {
        return array_key_exists($key, $row) && is_string($row[$key]) ? $row[$key] : '';
    }
}
