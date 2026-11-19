<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

/**
 * The CDN's purge API.
 *
 * @api
 */
interface EdgeApiInterface
{
    /**
     * Whether the credentials can read the zone. Null when they can, or why
     * not.
     */
    public function problem(): ?string;

    /**
     * @param list<string> $tags At most {@see CloudflareApi::BATCH} at a time.
     *
     * @throws EdgeApiException
     */
    public function purgeTags(array $tags): void;

    /**
     * @param list<string> $urls At most {@see CloudflareApi::BATCH} at a time.
     *
     * @throws EdgeApiException
     */
    public function purgeUrls(array $urls): void;
}
