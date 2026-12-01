<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use Override;
use parallelogram\cache\prune\ElementUrisInterface;

/**
 * Finds elements by URI the way Craft routes requests to them: live
 * elements only, matched whatever their letter case.
 *
 * @internal
 */
final readonly class ElementUris implements ElementUrisInterface
{
    #[Override]
    public function uriFor(string $uri, int $siteId): ?string
    {
        return Craft::$app->getElements()->getElementByUri($uri, $siteId, enabledOnly: true)?->uri;
    }
}
