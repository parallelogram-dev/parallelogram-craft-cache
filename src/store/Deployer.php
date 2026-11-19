<?php

declare(strict_types=1);

namespace parallelogram\cache\store;

use parallelogram\cache\purge\Purger;
use Random\RandomException;

use function count;

/**
 * Purges everything when the build stamp differs from the one recorded at
 * the last deploy, then records the new one.
 *
 * @api
 */
final readonly class Deployer
{
    public function __construct(
        private Purger $purger,
        private PageFilesInterface $files,
    ) {}

    /**
     * Purges everything when the stamp has changed since the last deploy.
     *
     * @return int|null The number of pages purged, or null when the stamp hadn't changed.
     *
     * @throws StorageException
     * @throws RandomException
     */
    public function deploy(Stamp $stamp): ?int
    {
        return $this->files->readMarker() === $stamp->value ? null : $this->redeploy($stamp);
    }

    /**
     * Purges everything whether or not the stamp has changed.
     *
     * @return int The number of pages purged.
     *
     * @throws StorageException
     * @throws RandomException
     */
    public function redeploy(Stamp $stamp): int
    {
        $purged = count($this->purger->all());
        $this->files->writeMarker($stamp->value);

        return $purged;
    }
}
