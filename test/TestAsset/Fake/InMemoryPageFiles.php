<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use DateTimeImmutable;
use Override;
use parallelogram\cache\store\FileScanInterface;
use parallelogram\cache\store\PageFilesInterface;

use function array_key_exists;
use function array_keys;

/**
 * An in-memory cache folder for unit tests. Every file counts as a page,
 * and {@see $temporaries} stands in for leftover temporary files.
 *
 * @internal
 */
final class InMemoryPageFiles implements PageFilesInterface, FileScanInterface
{
    public bool $cleared = false;

    /**
     * @var array<string, string>
     */
    public array $files = [];

    public ?string $marker = null;

    public int $temporaries = 0;

    #[Override]
    public function clear(): void
    {
        $this->files   = [];
        $this->marker  = null;
        $this->cleared = true;
    }

    #[Override]
    public function delete(string $path): void
    {
        unset($this->files[$path]);
    }

    #[Override]
    public function deleteTemporaries(DateTimeImmutable $before): int
    {
        $deleted           = $this->temporaries;
        $this->temporaries = 0;

        return $deleted;
    }

    #[Override]
    public function exists(string $path): bool
    {
        return array_key_exists($path, $this->files);
    }

    #[Override]
    public function pagePaths(): array
    {
        return array_keys($this->files);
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
