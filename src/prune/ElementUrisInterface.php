<?php

declare(strict_types=1);

namespace parallelogram\cache\prune;

/**
 * Finds the element Craft would route a URI to, and gives its own URI.
 *
 * @api
 */
interface ElementUrisInterface
{
    /**
     * The URI of the live element Craft routes the given URI to on the site
     * (Craft matches URIs whatever their letter case), or null when no
     * element matches.
     */
    public function uriFor(string $uri, int $siteId): ?string;
}
