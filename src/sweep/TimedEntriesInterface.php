<?php

declare(strict_types=1);

namespace parallelogram\cache\sweep;

use DateTimeImmutable;

/**
 * Entries whose post date or expiry date fell inside a span of time: their
 * pages changed without anyone saving them, so their caches are
 * invalidated.
 *
 * @api
 */
interface TimedEntriesInterface
{
    /**
     * Invalidates the caches of entries that went live or expired after
     * `$from`, up to and including `$to`.
     *
     * @return int How many entries were invalidated.
     */
    public function invalidate(DateTimeImmutable $from, DateTimeImmutable $to): int;
}
