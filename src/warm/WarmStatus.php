<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

/**
 * What warming one URL achieved.
 *
 * @api
 */
enum WarmStatus: string
{
    /**
     * A current file exists for the URL now, whether it was just rendered or
     * already there.
     */
    case Cached = 'cached';

    /**
     * Craft rendered the URL but the page isn't one that's cached: an error
     * status, an excluded URI, a query string that bypasses the cache, or
     * caching turned off.
     */
    case NotCached = 'not-cached';

    /**
     * The URL couldn't be rendered at all.
     */
    case Failed = 'failed';
}
