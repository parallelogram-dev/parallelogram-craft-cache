<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

/**
 * URLs waiting to be warmed again after a purge.
 *
 * @api
 */
interface PendingUrlsInterface
{
    /**
     * Adds URLs, once each however often they're added.
     *
     * @param list<string> $urls
     */
    public function add(array $urls): void;

    public function count(): int;

    /**
     * Takes up to the given number of waiting URLs, oldest first.
     *
     * @return list<string>
     */
    public function take(int $limit): array;
}
