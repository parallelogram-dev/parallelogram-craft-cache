<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

use function array_keys;
use function implode;
use function sha1;
use function strlen;
use function strtolower;
use function substr;

/**
 * The `Cache-Tag` values Cloudflare stores with an edge copy of a page, and
 * purges by.
 *
 * Every page carries `{prefix}-all` and `{prefix}-site-{id}`, so a whole
 * install or site can be purged by tag. Each tag the page used while it
 * rendered becomes `{prefix}-` plus 16 hex characters of its SHA-1: Craft's
 * tags contain backslashes and can run long, while Cloudflare wants short
 * printable ASCII without spaces, treats tags case-insensitively, and caps
 * the header at 16 KB including commas
 * (https://developers.cloudflare.com/cache/how-to/purge-cache/purge-by-tags/).
 * The same mapping turns invalidated tags into the tags to purge.
 *
 * Tags that don't fit in the header are left off; the page's URL is purged
 * as well whenever it's purged, so it can't go stale at the edge.
 *
 * @api
 */
final readonly class EdgeTags
{
    /**
     * Cloudflare's limit on the whole `Cache-Tag` header value, in bytes.
     */
    public const int HEADER_LIMIT = 16_384;

    public function __construct(
        private string $prefix,
    ) {}

    public function all(): string
    {
        return "{$this->prefix}-all";
    }

    /**
     * The header value for a page: its install and site tags first, then as
     * many of its own tags as fit.
     *
     * @param list<string> $tags The tags the page used, as the page index stores them.
     */
    public function header(int $siteId, array $tags): string
    {
        $values = [$this->all() => true, $this->site($siteId) => true];
        $length = strlen($this->all()) + 1 + strlen($this->site($siteId));

        foreach ($tags as $tag) {
            $value = $this->of($tag);

            if (($values[$value] ?? false) || ($length + 1 + strlen($value)) > self::HEADER_LIMIT) {
                continue;
            }

            $values[$value] = true;
            $length         += 1 + strlen($value);
        }

        return implode(',', array_keys($values));
    }

    /**
     * The edge tag for one tag the page index stores.
     */
    public function of(string $tag): string
    {
        return $this->prefix . '-' . substr(sha1(strtolower($tag)), offset: 0, length: 16);
    }

    public function site(int $siteId): string
    {
        return "{$this->prefix}-site-{$siteId}";
    }
}
