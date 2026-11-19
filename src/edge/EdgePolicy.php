<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

/**
 * The headers that let Cloudflare keep a page at the edge, or keep it from
 * doing so.
 *
 * Cacheable pages may be held at the edge for `s-maxage` seconds, and never
 * by browsers, so a purge reaches every visitor on their next request.
 * Everything else, including pages for visitors with the bypass cookie, is
 * private.
 *
 * @api
 */
final readonly class EdgePolicy
{
    public const string CACHE_CONTROL = 'Cache-Control';

    public const string CACHE_TAG = 'Cache-Tag';

    public const string PRIVATE = 'private, no-store';

    public function __construct(
        public EdgeTags $tags,
        public int $sharedMaxAge,
    ) {}

    /**
     * @param list<string> $tags The tags the page used, as the page index stores them.
     *
     * @return array<string, string>
     */
    public function cacheable(int $siteId, array $tags): array
    {
        return [
            self::CACHE_CONTROL => "public, max-age=0, s-maxage={$this->sharedMaxAge}",
            self::CACHE_TAG     => $this->tags->header($siteId, $tags),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function private(): array
    {
        return [self::CACHE_CONTROL => self::PRIVATE];
    }
}
