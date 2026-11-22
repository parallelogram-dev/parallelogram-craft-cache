<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use function preg_match;
use function restore_error_handler;
use function set_error_handler;

/**
 * A URI pattern for including or excluding pages, for one site (by UID) or
 * every site (an empty site UID).
 *
 * A wildcard pattern matches the whole address: `/shop/*` is every page
 * under /shop, and `/` the home page. A regular expression works as in
 * Blitz, so imported ones keep working unchanged: no delimiters, matched
 * anywhere in the URI (which has no leading slash, and is empty for the
 * home page). `*` on its own matches every URI either way.
 *
 * @api
 */
final readonly class UriPattern
{
    public function __construct(
        public string $pattern,
        public string $siteUid = '',
        public UriPatternKind $kind = UriPatternKind::Regex,
    ) {}

    /**
     * Whether a pattern is a regular expression PHP can compile.
     */
    public static function compiles(string $pattern, UriPatternKind $kind = UriPatternKind::Regex): bool
    {
        $failed = false;

        set_error_handler(static function () use (&$failed): bool {
            $failed = true;

            return true;
        });

        try {
            $result = preg_match(self::delimited($kind->regex($pattern)), subject: '');
        } finally {
            restore_error_handler();
        }

        return ! $failed && false !== $result;
    }

    private static function delimited(string $body): string
    {
        return "#{$body}#u";
    }

    public function matches(string $siteUid, string $uri): bool
    {
        return (
            ('' === $this->siteUid || $this->siteUid === $siteUid)
                && 1 === preg_match(self::delimited($this->kind->regex($this->pattern)), $uri)
        );
    }
}
