<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Closure;
use Craft;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\store\StorageException;
use Random\RandomException;

/**
 * Turns tag invalidations (from Craft's element saves, or from other
 * Parallelogram plugins through craft-kit) into purges, and passes on the
 * URLs that went.
 *
 * A file that can't be deleted is logged rather than failing the save that
 * raised the purge.
 *
 * @internal
 */
final readonly class Purges
{
    /**
     * @param Closure(): Purger $purger
     * @param Closure(list<string>, list<string>): void $purged Takes the URLs purged and the tags that purged them.
     */
    public function __construct(
        private Closure $purger,
        private Closure $purged,
    ) {}

    /**
     * @param list<string> $tags
     */
    public function purge(array $tags): void
    {
        try {
            $urls = ($this->purger)()->tags($tags);
        } catch (StorageException|RandomException $exception) {
            Craft::error("Couldn't purge cached pages: {$exception->getMessage()}", __METHOD__);

            return;
        }

        if ([] !== $urls) {
            ($this->purged)($urls, $tags);
        }
    }
}
