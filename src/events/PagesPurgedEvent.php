<?php

declare(strict_types=1);

namespace parallelogram\cache\events;

use yii\base\Event;

/**
 * Fired after cached pages were deleted, with the URLs they were cached for,
 * so they can be warmed again.
 *
 * @api
 */
final class PagesPurgedEvent extends Event
{
    /**
     * @var list<string>
     */
    public array $urls = [];
}
