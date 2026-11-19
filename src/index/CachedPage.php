<?php

declare(strict_types=1);

namespace parallelogram\cache\index;

/**
 * A page that's in the cache: its file (relative to the cache folder), the
 * URL it was rendered for, and its site.
 *
 * @api
 */
final readonly class CachedPage
{
    public function __construct(
        public string $path,
        public string $url,
        public int $siteId,
    ) {}
}
