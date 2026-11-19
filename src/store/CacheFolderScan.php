<?php

declare(strict_types=1);

namespace parallelogram\cache\store;

use DateTimeImmutable;
use FilesystemIterator;
use Override;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function is_dir;
use function is_file;
use function preg_match;
use function restore_error_handler;
use function set_error_handler;
use function str_ends_with;
use function strlen;
use function substr;
use function unlink;

/**
 * Looks through the cache folder on the local file system.
 *
 * @api
 */
final readonly class CacheFolderScan implements FileScanInterface
{
    private const string PAGE_NAME = '/^index(~[0-9a-f]{40})?\.html$/';

    public function __construct(
        private string $root,
    ) {}

    /**
     * @throws StorageException
     */
    private static function unlink(string $file): void
    {
        set_error_handler(
            /** @throws StorageException */
            static function (int $level, string $message): never {
                throw new StorageException($message, $level);
            },
        );

        try {
            unlink($file);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @throws StorageException When a file can't be deleted.
     */
    #[Override]
    public function deleteTemporaries(DateTimeImmutable $before): int
    {
        $deleted = 0;

        foreach ($this->files() as $file) {
            if (! str_ends_with($file->getFilename(), '.tmp') || (int) $file->getMTime() >= $before->getTimestamp()) {
                continue;
            }

            self::unlink($file->getPathname());
            ++$deleted;
        }

        return $deleted;
    }

    #[Override]
    public function exists(string $path): bool
    {
        return is_file("{$this->root}/{$path}");
    }

    #[Override]
    public function pagePaths(): array
    {
        $paths  = [];
        $prefix = strlen($this->root) + 1;

        foreach ($this->files() as $file) {
            if (1 !== preg_match(self::PAGE_NAME, $file->getFilename())) {
                continue;
            }

            $paths[] = substr($file->getPathname(), $prefix);
        }

        return $paths;
    }

    /**
     * Every file in the cache folder, at any depth (the iterator yields only
     * leaves, so folders never appear).
     *
     * @return list<SplFileInfo>
     */
    private function files(): array
    {
        if (! is_dir($this->root)) {
            return [];
        }

        $files = [];

        /** @var SplFileInfo $entry */
        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
        ) as $entry) {
            $files[] = $entry;
        }

        return $files;
    }
}
