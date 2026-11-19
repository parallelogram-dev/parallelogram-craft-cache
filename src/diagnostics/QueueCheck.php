<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

use DateInterval;
use DateTimeImmutable;

/**
 * Whether purged pages are being warmed again: URLs that have waited much
 * longer than the refresh delay mean nothing is running Craft's queue.
 *
 * @api
 */
final class QueueCheck
{
    /**
     * How long past the refresh delay a URL may wait before it's a worry.
     */
    private const int GRACE = 600;

    public static function of(int $waiting, ?DateTimeImmutable $oldest, DateTimeImmutable $now, int $delay): Check
    {
        $title = 'Re-warming';

        if (0 === $waiting || null === $oldest) {
            return new Check($title, CheckStatus::Ok, 'No purged pages are waiting to be warmed again.');
        }

        $late = $now->sub(new DateInterval('PT' . ($delay + self::GRACE) . 'S'));

        return $oldest < $late
            ? new Check(
                $title,
                CheckStatus::Warning,
                "{$waiting} purged page(s) have waited since {$oldest->format('j M Y, H:i e')}. Check that Craft's "
                    . 'queue is running (a queue/listen daemon, or a cron job running queue/run).',
            )
            : new Check($title, CheckStatus::Ok, "{$waiting} purged page(s) are about to be warmed again.");
    }
}
