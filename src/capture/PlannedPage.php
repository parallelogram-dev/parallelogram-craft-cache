<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

/**
 * Where a cacheable page's file lives, relative to the cache folder, and the
 * URL it was rendered for.
 *
 * @api
 */
final readonly class PlannedPage
{
    public function __construct(
        public string $path,
        public string $url,
    ) {}
}
