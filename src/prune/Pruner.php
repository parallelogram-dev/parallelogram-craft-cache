<?php

declare(strict_types=1);

namespace parallelogram\cache\prune;

use parallelogram\cache\capture\CanonicalPath;
use parallelogram\cache\capture\QueryKind;
use parallelogram\cache\capture\QueryRules;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\index\PageIndexInterface;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\store\StorageException;

use function array_filter;
use function array_values;
use function parse_str;
use function parse_url;
use function trim;

use const PHP_URL_PATH;
use const PHP_URL_QUERY;

/**
 * Deletes stored pages that wouldn't be stored today: those whose query
 * string has a parameter that's neither allowlisted nor ignored, and an
 * element's page stored under a spelling that differs in letter case from
 * its URI. Pages no element matches (custom routes) are only checked for
 * their query string.
 *
 * @api
 */
final readonly class Pruner
{
    public function __construct(
        private PageIndexInterface $index,
        private Purger $purger,
        private QueryRules $queries,
        private CanonicalPath $paths,
        private ElementUrisInterface $elements,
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
            fn(CachedPage $page): bool => ! $this->isStorable($page),
        )));
    }

    private function isStorable(CachedPage $page): bool
    {
        $query = [];
        parse_str((string) parse_url($page->url, PHP_URL_QUERY), $query);

        if (QueryKind::Bypass === $this->queries->decide($query)->kind) {
            return false;
        }

        $path = trim((string) parse_url($page->url, PHP_URL_PATH), characters: '/');
        [$uri, $pageNum] = $this->paths->split($path);

        return $this->paths->isCanonical($path, $this->elements->uriFor($uri, $page->siteId), $pageNum);
    }
}
