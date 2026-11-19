<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

/**
 * The PHP command-line binary that renders pages. A queue job run by a web
 * request (Craft's automatic queue runner) is inside PHP-FPM, whose binary
 * can't run scripts, so outside the command line it falls back to `php` on
 * the PATH unless a binary is configured.
 *
 * @api
 */
final class PhpBinary
{
    public static function resolve(string $configured, string $sapi, string $binary): string
    {
        if ('' !== $configured) {
            return $configured;
        }

        return 'cli' === $sapi && '' !== $binary ? $binary : 'php';
    }
}
