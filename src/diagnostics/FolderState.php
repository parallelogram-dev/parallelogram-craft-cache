<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * Whether pages can be written to the cache folder.
 *
 * @api
 */
enum FolderState
{
    case Off;
    case Unwritable;
    case Writable;
}
