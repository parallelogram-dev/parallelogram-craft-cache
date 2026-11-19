<?php

declare(strict_types=1);

namespace parallelogram\cache\index;

use DateTimeImmutable;

/**
 * When cached pages were rendered.
 *
 * @api
 */
interface PageAgesInterface
{
    /**
     * Pages rendered before the given time.
     *
     * @return list<CachedPage>
     */
    public function olderThan(DateTimeImmutable $before): array;

    /**
     * When the oldest page still cached was rendered, if any is.
     */
    public function oldest(): ?DateTimeImmutable;
}
