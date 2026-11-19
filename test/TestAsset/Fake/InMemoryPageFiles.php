<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\store\PageFilesInterface;

/**
 * An in-memory cache folder for unit tests.
 *
 * @internal
 */
final class InMemoryPageFiles implements PageFilesInterface
{
    public bool $cleared = false;

    /**
     * @var array<string, string>
     */
    public array $files = [];

    public ?string $marker = null;

    #[Override]
    public function clear(): void
    {
        $this->files   = [];
        $this->cleared = true;
    }

    #[Override]
    public function delete(string $path): void
    {
        unset($this->files[$path]);
    }

    #[Override]
    public function read(string $path): ?string
    {
        return $this->files[$path] ?? null;
    }

    #[Override]
    public function readMarker(): ?string
    {
        return $this->marker;
    }

    #[Override]
    public function write(string $path, string $contents): void
    {
        $this->files[$path] = $contents;
    }

    #[Override]
    public function writeMarker(string $value): void
    {
        $this->marker = $value;
    }
}
