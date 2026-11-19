<?php

declare(strict_types=1);

namespace parallelogram\cache\sweep;

/**
 * What a sweep did: how many entries it found going live or expiring, the
 * URLs of pages deleted for being older than the max age, and the orphan
 * clean-up, when this sweep ran one.
 *
 * @api
 */
final readonly class SweepResult
{
    /**
     * @param list<string> $agedUrls
     */
    public function __construct(
        public int $timedEntries,
        public array $agedUrls,
        public ?OrphanResult $orphans,
    ) {}
}
