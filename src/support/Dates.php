<?php

declare(strict_types=1);

namespace parallelogram\cache\support;

use DateTimeImmutable;

use function is_string;

/**
 * Reads dates as the database stores them: `Y-m-d H:i:s`, in UTC.
 *
 * @internal
 */
final class Dates
{
    public static function fromDb(mixed $value): ?DateTimeImmutable
    {
        $date = is_string($value) ? DateTimeImmutable::createFromFormat('Y-m-d H:i:s e', "{$value} UTC") : false;

        return false === $date ? null : $date;
    }
}
