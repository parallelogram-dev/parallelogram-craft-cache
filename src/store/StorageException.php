<?php

declare(strict_types=1);

namespace parallelogram\cache\store;

use RuntimeException;

/**
 * The cache folder couldn't be read or written.
 *
 * @api
 */
final class StorageException extends RuntimeException {}
