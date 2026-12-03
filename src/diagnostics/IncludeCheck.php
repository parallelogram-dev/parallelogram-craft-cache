<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * Whether nginx has the include, judged from the request being served
 * rather than a second one: the `http` map turns the include's own
 * variable into `P_CACHE_INCLUDE`, which the PHP location passes on with
 * `fastcgi_param`. Needs no request through a CDN, and works before
 * anything is cached.
 *
 * @api
 */
final class IncludeCheck
{
    public const string PARAM = 'P_CACHE_INCLUDE';

    public const string TITLE = 'nginx include';

    /**
     * @param string|null $flag What nginx passed as `P_CACHE_INCLUDE`; null when the PHP location doesn't pass it.
     */
    public static function of(?string $flag): Check
    {
        return match (true) {
            null === $flag => new Check(
                self::TITLE,
                CheckStatus::Info,
                'nginx doesn\'t tell PHP whether the include is installed. Add '
                    . '`fastcgi_param '
                    . self::PARAM
                    . ' $p_cache_include;` to the PHP location, with the map '
                    . 'from Server setup, to see it here.',
            ),
            '1' === $flag  => new Check(
                self::TITLE,
                CheckStatus::Ok,
                'nginx has the include: it tries the cached file before it starts PHP.',
            ),
            default        => new Check(
                self::TITLE,
                CheckStatus::Warning,
                'nginx doesn\'t have the include for this site, so PHP serves every cached page. Install the '
                    . 'include from Server setup and reload nginx.',
            ),
        };
    }
}
