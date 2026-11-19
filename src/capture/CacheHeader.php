<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

/**
 * The `X-P-Cache` response header, which says how a page was answered:
 *
 * - `hit (nginx)`: nginx sent the cached file without PHP;
 * - `hit (php)`: PHP sent the cached file (a query variant, or the nginx
 *   include isn't installed);
 * - `miss`: the page was rendered and has just been cached;
 * - `bypass`: the page could have been cached, but the visitor carries the
 *   bypass cookie (they're logged in).
 *
 * Pages that can't be cached at all get no header.
 *
 * @api
 */
final class CacheHeader
{
    public const string BYPASS = 'bypass';

    public const string HIT_NGINX = 'hit (nginx)';

    public const string HIT_PHP = 'hit (php)';

    public const string MISS = 'miss';

    public const string NAME = 'X-P-Cache';
}
