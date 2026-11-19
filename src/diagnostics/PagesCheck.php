<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

use function array_sum;

/**
 * How many pages are cached for each site, and how many are older than the
 * max age (which the sweep should have deleted).
 *
 * @api
 */
final class PagesCheck
{
    /**
     * @param array<string, int> $perSite Cached pages by site name.
     */
    public static function of(array $perSite, int $aged, int $maxAge): Check
    {
        $title   = 'Cached pages';
        $details = [];

        foreach ($perSite as $site => $count) {
            $details[] = "{$site}: {$count}";
        }

        if ($aged > 0) {
            return new Check(
                $title,
                CheckStatus::Warning,
                "{$aged} page(s) are older than {$maxAge} day(s); the sweep should have deleted them.",
                $details,
            );
        }

        $total = array_sum($perSite);

        return new Check(
            $title,
            0 === $total ? CheckStatus::Info : CheckStatus::Ok,
            0 === $total ? 'Nothing is cached yet.' : "{$total} page(s) are cached.",
            $details,
        );
    }
}
