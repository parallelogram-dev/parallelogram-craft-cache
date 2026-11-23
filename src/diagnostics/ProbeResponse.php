<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * What came back when the diagnostics page requested a cached URL: the
 * status code, the `X-P-Cache` header (every value, joined), whether the
 * body carries a Parallelogram Cache build stamp, and whether Cloudflare
 * answered from its own cache.
 *
 * @api
 */
final readonly class ProbeResponse
{
    public function __construct(
        public int $status,
        public string $cacheHeader,
        public bool $hasStamp,
        public bool $fromCloudflare = false,
    ) {}
}
