<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

use parallelogram\cache\index\TagKey;
use parallelogram\cache\purge\PurgeScope;

/**
 * What to purge from the edge after pages were purged from the cache
 * folder: the tags the invalidation reached, and the pages' URLs.
 *
 * A purge of everything becomes the install's `all` tag alone, without a
 * URL per page.
 *
 * @api
 */
final readonly class EdgePurge
{
    /**
     * @param list<string> $tags
     * @param list<string> $urls
     */
    public function __construct(
        public array $tags = [],
        public array $urls = [],
    ) {}

    /**
     * @param list<string> $urls
     */
    public static function of(PurgeScope $scope, EdgeTags $tags, array $urls): self
    {
        if ($scope->everything) {
            return new self([$tags->all()]);
        }

        $edge = [];

        foreach ($scope->sites as $siteId) {
            $edge[] = $tags->site($siteId);
        }

        foreach (TagKey::ofAll($scope->tags) as $tag) {
            $edge[] = $tags->of($tag);
        }

        return new self($edge, $urls);
    }

    public function isEmpty(): bool
    {
        return [] === $this->tags && [] === $this->urls;
    }
}
