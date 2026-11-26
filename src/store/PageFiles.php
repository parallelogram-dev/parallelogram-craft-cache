<?php

declare(strict_types=1);

namespace parallelogram\cache\store;

use Closure;
use FilesystemIterator;
use Override;
use Random\RandomException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function bin2hex;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function is_file;
use function is_readable;
use function mkdir;
use function random_bytes;
use function rename;
use function restore_error_handler;
use function rmdir;
use function set_error_handler;
use function trim;
use function unlink;

/**
 * The cache folder on the local file system.
 *
 * @api
 */
final readonly class PageFiles implements PageFilesInterface
{
    private const string MARKER = '.build';

    public function __construct(
        private string $root,
    ) {}

    /**
     * Runs file system calls, turning any PHP warning they raise into a
     * {@see StorageException}.
     *
     * @param Closure(): mixed $call
     *
     * @throws StorageException
     */
    private static function attempt(Closure $call): void
    {
        set_error_handler(
            /** @throws StorageException */
            static function (int $level, string $message): never {
                throw new StorageException($message, $level);
            },
        );

        try {
            $call();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * Makes the folder, or leaves it be when it's already there: another
     * request writing a page in the same folder can make it first, so a
     * folder that exists by the time mkdir() fails is fine.
     *
     * @throws StorageException When the folder can't be made.
     */
    private static function makeDirectory(string $directory): void
    {
        try {
            self::attempt(static fn(): bool => mkdir($directory, permissions: 0o775, recursive: true));
        } catch (StorageException $exception) {
            if (! is_dir($directory)) {
                throw $exception;
            }
        }
    }

    #[Override]
    public function clear(): void
    {
        if (! is_dir($this->root)) {
            return;
        }

        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        self::attempt(function () use ($entries): void {
            /** @var SplFileInfo $entry */
            foreach ($entries as $entry) {
                $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
            }

            rmdir($this->root);
        });
    }

    #[Override]
    public function delete(string $path): void
    {
        $file = $this->file($path);

        if (is_file($file)) {
            self::attempt(static fn(): bool => unlink($file));
        }
    }

    #[Override]
    public function read(string $path): ?string
    {
        $file = $this->file($path);

        if (! is_file($file) || ! is_readable($file)) {
            return null;
        }

        return (string) file_get_contents($file);
    }

    #[Override]
    public function readMarker(): ?string
    {
        $value = $this->read(self::MARKER);

        return null === $value ? null : trim($value);
    }

    /**
     * @throws StorageException When the file can't be written.
     * @throws RandomException When no random name can be made for the temporary file.
     */
    #[Override]
    public function write(string $path, string $contents): void
    {
        $file      = $this->file($path);
        $directory = dirname($file);
        $temporary = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';

        self::makeDirectory($directory);
        self::attempt(static function () use ($temporary, $contents, $file): void {
            file_put_contents($temporary, $contents);
            rename($temporary, $file);
        });
    }

    #[Override]
    public function writeMarker(string $value): void
    {
        $this->write(self::MARKER, $value);
    }

    private function file(string $path): string
    {
        return "{$this->root}/{$path}";
    }
}
