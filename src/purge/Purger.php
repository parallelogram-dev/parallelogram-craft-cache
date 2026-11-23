<?php

declare(strict_types=1);

namespace parallelogram\cache\purge;

use parallelogram\cache\index\CachedPage;
use parallelogram\cache\index\PageIndexInterface;
use parallelogram\cache\store\PageFilesInterface;
use parallelogram\cache\store\StorageException;
use Random\RandomException;

use function array_map;
use function array_merge;
use function array_values;

/**
 * Deletes cached pages straight away, so the next visitor gets a fresh
 * render, and says which URLs went (for re-warming).
 *
 * @api
 */
final readonly class Purger
{
    /**
     * @param list<string> $everythingTags Tags that purge every page.
     */
    public function __construct(
        private PageIndexInterface $index,
        private PageFilesInterface $files,
        private array $everythingTags = [],
    ) {}

    /**
     * @param list<CachedPage> $pages
     *
     * @return list<string>
     */
    private static function urls(array $pages): array
    {
        return array_map(static fn(CachedPage $page): string => $page->url, $pages);
    }

    /**
     * Deletes every cached page. The build marker the deploy purge wrote is
     * kept, as what's left (nothing) still belongs to that build.
     *
     * @return list<string> The URLs that were cached.
     *
     * @throws StorageException
     * @throws RandomException When the marker can't be written back.
     */
    public function all(): array
    {
        $marker = $this->files->readMarker();
        $urls   = $this->discard();

        if (null !== $marker) {
            $this->files->writeMarker($marker);
        }

        return $urls;
    }

    /**
     * Deletes every cached page and the cache folder with them, build marker
     * included, for when caching stops: the next deploy purges again.
     *
     * @return list<string> The URLs that were cached.
     *
     * @throws StorageException
     */
    public function discard(): array
    {
        $urls = self::urls($this->index->all());

        $this->files->clear();
        $this->index->clear();

        return $urls;
    }

    /**
     * Deletes particular pages.
     *
     * @param list<CachedPage> $pages
     *
     * @return list<string> Their URLs.
     *
     * @throws StorageException
     */
    public function pages(array $pages): array
    {
        foreach ($pages as $page) {
            $this->files->delete($page->path);
        }

        if ([] !== $pages) {
            $this->index->remove($pages);
        }

        return self::urls($pages);
    }

    /**
     * Deletes the pages the invalidated tags reach.
     *
     * @param list<string> $tags
     *
     * @return list<string> The URLs of the pages deleted.
     *
     * @throws StorageException
     * @throws RandomException When purging everything can't write the build marker back.
     */
    public function tags(array $tags): array
    {
        $scope = PurgeScope::of($tags, $this->everythingTags);

        if ($scope->everything) {
            return $this->all();
        }

        $found = [];

        foreach ($scope->sites as $siteId) {
            $found[] = $this->index->forSite($siteId);
        }

        if ([] !== $scope->tags) {
            $found[] = $this->index->forTags($scope->tags);
        }

        $pages = [];

        foreach (array_merge(...$found) as $page) {
            $pages[$page->path] = $page;
        }

        return $this->pages(array_values($pages));
    }
}
