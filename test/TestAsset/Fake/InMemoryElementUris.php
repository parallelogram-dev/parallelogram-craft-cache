<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\prune\ElementUrisInterface;

use function mb_strtolower;

/**
 * Element URIs for unit tests, matched whatever their letter case as Craft
 * matches them.
 *
 * @internal
 */
final readonly class InMemoryElementUris implements ElementUrisInterface
{
    /**
     * @param array<int, list<string>> $uris Each site's element URIs.
     */
    public function __construct(
        private array $uris = [],
    ) {}

    #[Override]
    public function uriFor(string $uri, int $siteId): ?string
    {
        $wanted = mb_strtolower('' === $uri ? '__home__' : $uri);

        foreach ($this->uris[$siteId] ?? [] as $known) {
            if (mb_strtolower($known) === $wanted) {
                return $known;
            }
        }

        return null;
    }
}
