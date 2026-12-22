<?php

declare(strict_types=1);

namespace parallelogram\cache\prune;

use parallelogram\cache\capture\HostRules;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\index\PageIndexInterface;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\store\StorageException;

use function array_filter;
use function array_values;

/**
 * Deletes stored pages under a host the site doesn't own. Earlier versions
 * stored them for any host a request named, and Cloudflare refuses to purge
 * a URL outside the zone.
 *
 * @api
 */
final readonly class HostPruner
{
    public function __construct(
        private PageIndexInterface $index,
        private Purger $purger,
        private HostRules $hosts,
    ) {}

    /**
     * @return list<string> The URLs of the pages deleted.
     *
     * @throws StorageException When a file can't be deleted.
     */
    public function prune(): array
    {
        return $this->purger->pages(array_values(array_filter(
            $this->index->all(),
            fn(CachedPage $page): bool => ! $this->hosts->allowsUrl($page->url),
        )));
    }
}
