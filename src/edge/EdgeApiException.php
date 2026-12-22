<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

use RuntimeException;

/**
 * The CDN refused a purge, or couldn't be reached.
 *
 * A purge is rejected when the CDN answered and trying the same request
 * again won't change that, as opposed to being rate limited, failing on its
 * side or out of reach.
 *
 * @api
 */
final class EdgeApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $rejected = false,
    ) {
        parent::__construct($message);
    }
}
