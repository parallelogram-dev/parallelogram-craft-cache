<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use function preg_match;
use function restore_error_handler;
use function set_error_handler;
use function str_replace;

/**
 * A URI pattern for including or excluding pages, for one site (by UID) or
 * every site (an empty site UID).
 *
 * Patterns work as in Blitz, so they import unchanged: a regular expression
 * without delimiters, matched anywhere in the URI (which has no leading
 * slash, and is empty for the home page). `*` on its own matches every URI.
 *
 * @api
 */
final readonly class UriPattern
{
    public function __construct(
        public string $pattern,
        public string $siteUid = '',
    ) {}

    /**
     * Whether a pattern is a regular expression PHP can compile.
     */
    public static function compiles(string $pattern): bool
    {
        $failed = false;

        set_error_handler(static function () use (&$failed): bool {
            $failed = true;

            return true;
        });

        try {
            $result = preg_match(self::regex($pattern), subject: '');
        } finally {
            restore_error_handler();
        }

        return ! $failed && false !== $result;
    }

    private static function regex(string $pattern): string
    {
        return '*' === $pattern
            ? '#.*#u'
            : '#'
            . str_replace(
                search: '#',
                replace: '\#',
                subject: $pattern,
            )
            . '#u';
    }

    public function matches(string $siteUid, string $uri): bool
    {
        return (
            ('' === $this->siteUid || $this->siteUid === $siteUid)
                && 1 === preg_match(self::regex($this->pattern), $uri)
        );
    }
}
