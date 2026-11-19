<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

use RuntimeException;

/**
 * The CDN refused a purge, or couldn't be reached.
 *
 * @api
 */
final class EdgeApiException extends RuntimeException {}
