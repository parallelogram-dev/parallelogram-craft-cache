<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

use DateInterval;
use DateTimeImmutable;

/**
 * Whether the sweep is running from cron: without it, entries that go live
 * or expire on a schedule never purge their pages.
 *
 * @api
 */
final class SweepCheck
{
    /**
     * A sweep this long ago means cron has stopped running it.
     */
    private const string LATE = 'PT30M';

    public static function of(?DateTimeImmutable $lastRun, DateTimeImmutable $now): Check
    {
        $title = 'Sweep';

        if (null === $lastRun) {
            return new Check(
                $title,
                CheckStatus::Warning,
                'The sweep has never run. Add it to cron every few minutes, so scheduled entries purge their '
                    . 'pages when they go live or expire.',
                action: CheckAction::sweep(),
            );
        }

        $when = $lastRun->format('j M Y, H:i e');

        return $lastRun < $now->sub(new DateInterval(self::LATE))
            ? new Check(
                $title,
                CheckStatus::Warning,
                "The sweep last ran {$when}. Check its cron job is still running.",
                action: CheckAction::sweep(),
            )
            : new Check($title, CheckStatus::Ok, "The sweep last ran {$when}.");
    }
}
