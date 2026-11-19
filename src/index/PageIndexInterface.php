<?php

declare(strict_types=1);

namespace parallelogram\cache\index;

/**
 * The record of which pages are cached and which tags each one used while
 * it rendered.
 *
 * @api
 */
interface PageIndexInterface
{
    /**
     * @return list<CachedPage>
     */
    public function all(): array;

    public function clear(): void;

    /**
     * @return list<CachedPage>
     */
    public function forSite(int $siteId): array;

    /**
     * Pages carrying any of the tags.
     *
     * @param list<string> $tags
     *
     * @return list<CachedPage>
     */
    public function forTags(array $tags): array;

    /**
     * Records a page and its tags, replacing any earlier record of it.
     *
     * @param list<string> $tags
     */
    public function record(CachedPage $page, array $tags): void;

    /**
     * @param list<CachedPage> $pages
     */
    public function remove(array $pages): void;
}
