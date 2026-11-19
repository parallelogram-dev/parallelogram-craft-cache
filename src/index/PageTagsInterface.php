<?php

declare(strict_types=1);

namespace parallelogram\cache\index;

/**
 * The tags a cached page used while it rendered, read back when the page
 * is served again.
 *
 * @api
 */
interface PageTagsInterface
{
    /**
     * @return list<string> The tags as the index stores them ({@see TagKey}).
     */
    public function tagsFor(string $path): array;
}
