<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

/**
 * Tags and URLs waiting to be purged from the edge.
 *
 * @api
 */
interface PendingPurgesInterface
{
    /**
     * Adds what to purge, once each however often it's added.
     */
    public function add(EdgePurge $purge): void;

    /**
     * Forgets tags and URLs once they've been purged.
     */
    public function done(EdgePurge $purge): void;

    /**
     * Up to the given number of waiting tags and of waiting URLs, oldest
     * first, left waiting until {@see done()}.
     */
    public function peek(int $limit): EdgePurge;
}
