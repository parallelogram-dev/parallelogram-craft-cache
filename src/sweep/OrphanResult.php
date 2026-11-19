<?php

declare(strict_types=1);

namespace parallelogram\cache\sweep;

/**
 * What an orphan clean-up removed: index rows whose file had gone, files
 * the index no longer listed, and temporary files from unfinished writes.
 *
 * @api
 */
final readonly class OrphanResult
{
    public function __construct(
        public int $rows,
        public int $files,
        public int $temporaries,
    ) {}
}
