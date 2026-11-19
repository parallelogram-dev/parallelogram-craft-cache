<?php

declare(strict_types=1);

namespace parallelogram\cache\events;

use yii\base\Event;

/**
 * Fired after cached pages were deleted, with the URLs they were cached for,
 * so they can be warmed again, and the invalidated tags that purged them
 * (none when the sweep deleted them for their age).
 *
 * @api
 */
final class PagesPurgedEvent extends Event
{
    /**
     * @var list<string>
     */
    public array $urls = [];

    /**
     * @var list<string>
     */
    public array $tags = [];
}
