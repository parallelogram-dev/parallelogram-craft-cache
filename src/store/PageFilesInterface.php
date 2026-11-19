<?php

declare(strict_types=1);

namespace parallelogram\cache\store;

use Random\RandomException;

/**
 * The cache folder: page files by path relative to it, plus a marker holding
 * the build stamp of the last deploy.
 *
 * @api
 */
interface PageFilesInterface
{
    /**
     * Deletes the whole cache folder.
     *
     * @throws StorageException
     */
    public function clear(): void;

    /**
     * @throws StorageException
     */
    public function delete(string $path): void;

    public function read(string $path): ?string;

    public function readMarker(): ?string;

    /**
     * Writes a page file atomically, so nginx never serves half a page.
     *
     * @throws StorageException
     * @throws RandomException
     */
    public function write(string $path, string $contents): void;

    /**
     * @throws StorageException
     * @throws RandomException
     */
    public function writeMarker(string $value): void;
}
