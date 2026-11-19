<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\store\PageFilesInterface;
use parallelogram\cache\store\StorageException;

/**
 * A cache folder whose deletes and writes always fail.
 *
 * @internal
 */
final readonly class FailingPageFiles implements PageFilesInterface
{
    public function __construct(
        private StorageException $exception,
    ) {}

    #[Override]
    public function clear(): void
    {
        throw $this->exception;
    }

    #[Override]
    public function delete(string $path): void
    {
        throw $this->exception;
    }

    #[Override]
    public function read(string $path): ?string
    {
        return null;
    }

    #[Override]
    public function readMarker(): ?string
    {
        return null;
    }

    #[Override]
    public function write(string $path, string $contents): void
    {
        throw $this->exception;
    }

    #[Override]
    public function writeMarker(string $value): void
    {
        throw $this->exception;
    }
}
