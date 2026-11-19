<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use parallelogram\cache\support\Lists;

/**
 * Which URIs may be cached: those matching an included pattern and no
 * excluded one.
 *
 * @api
 */
final readonly class UriRules
{
    /**
     * @param list<UriPattern> $included
     * @param list<UriPattern> $excluded
     */
    public function __construct(
        public array $included,
        public array $excluded = [],
    ) {}

    public function allows(string $siteUid, string $uri): bool
    {
        $matches = static fn(UriPattern $pattern): bool => $pattern->matches($siteUid, $uri);

        return Lists::any($this->included, $matches) && ! Lists::any($this->excluded, $matches);
    }
}
