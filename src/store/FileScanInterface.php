<?php

declare(strict_types=1);

namespace parallelogram\cache\store;

use DateTimeImmutable;

/**
 * Looks through the cache folder for files the page index doesn't know
 * about.
 *
 * @api
 */
interface FileScanInterface
{
    /**
     * Deletes temporary files left by writes that never finished, when
     * they're older than the given time.
     *
     * @return int How many were deleted.
     *
     * @throws StorageException
     */
    public function deleteTemporaries(DateTimeImmutable $before): int;

    public function exists(string $path): bool;

    /**
     * Every cached page file, as paths relative to the cache folder.
     *
     * @return list<string>
     */
    public function pagePaths(): array;
}
