<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use function preg_quote;
use function str_replace;
use function trim;

/**
 * How a URI pattern is written: a plain wildcard like `/shop/*`, matched
 * against the whole address, or a regular expression as Blitz takes them,
 * matched anywhere in the URI.
 *
 * @api
 */
enum UriPatternKind: string
{
    case Regex    = 'regex';
    case Wildcard = 'wildcard';

    /**
     * The pattern as a regular expression body, without delimiters.
     */
    public function regex(string $pattern): string
    {
        if ('*' === $pattern) {
            return '.*';
        }

        if (self::Regex === $this) {
            return str_replace(
                search: '#',
                replace: '\#',
                subject: $pattern,
            );
        }

        $quoted = preg_quote(trim($pattern, characters: '/'), delimiter: '#');

        return (
            '^'
                . str_replace(
                    search: '\*',
                    replace: '.*',
                    subject: $quoted,
                )
                . '$'
        );
    }
}
