<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * Whether Cloudflare edge caching can purge: the credentials reach the
 * zone. Skipped while edge caching is off.
 *
 * @api
 */
final class EdgeCheck
{
    private const string TITLE = 'Cloudflare';

    public static function of(?string $problem): Check
    {
        return null === $problem
            ? new Check(
                self::TITLE,
                CheckStatus::Ok,
                'The API token can read the zone, so pages are purged from the edge.',
            )
            : new Check(
                self::TITLE,
                CheckStatus::Error,
                "Pages can't be purged from the edge, so they stay there until s-maxage runs out: {$problem}",
            );
    }

    public static function off(): Check
    {
        return new Check(self::TITLE, CheckStatus::Info, 'Edge caching is off; Cloudflare keeps no pages.');
    }
}
