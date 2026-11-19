<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Integration\store;

use DateTimeImmutable;
use FilesystemIterator;
use Override;
use parallelogram\cache\store\CacheFolderScan;
use parallelogram\cache\store\StorageException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Random\RandomException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;

use function bin2hex;
use function chmod;
use function dirname;
use function file_put_contents;
use function is_dir;
use function is_file;
use function mkdir;
use function random_bytes;
use function rmdir;
use function sort;
use function str_repeat;
use function sys_get_temp_dir;
use function touch;
use function unlink;

/**
 * @internal
 */
#[CoversClass(CacheFolderScan::class)]
#[UsesClass(StorageException::class)]
#[Group('integration')]
final class CacheFolderScanTest extends TestCase
{
    private string $root = '';

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesOnlyTemporaryFilesOlderThanTheCutOff(): void
    {
        $this->put('https/a/news/index.html.abc.tmp', mtime: 1_000);
        $this->put('https/a/about/index.html.def.tmp', mtime: 5_000);
        $this->put('https/a/news/index.html', mtime: 1_000);

        $deleted = (new CacheFolderScan($this->root))->deleteTemporaries(new DateTimeImmutable('@2000'));

        static::assertSame([1, false, true, true], [
            $deleted,
            is_file("{$this->root}/https/a/news/index.html.abc.tmp"),
            is_file("{$this->root}/https/a/about/index.html.def.tmp"),
            is_file("{$this->root}/https/a/news/index.html"),
        ]);
    }

    #[Test]
    public function findsNothingInAFolderThatDoesntExist(): void
    {
        $scan = new CacheFolderScan("{$this->root}/missing");

        static::assertSame([[], false], [$scan->pagePaths(), $scan->exists('news/index.html')]);
    }

    #[Test]
    public function listsPageFilesAndTheirVariantsOnly(): void
    {
        $this->put('https/a/news/index.html');
        $this->put('https/a/news/index~' . str_repeat('a', times: 40) . '.html');
        $this->put('https/a/news/index.html.abc.tmp');
        $this->put('.build');
        $this->put('https/a/notes.txt');
        mkdir("{$this->root}/https/a/empty", recursive: true);

        $paths = (new CacheFolderScan($this->root))->pagePaths();
        sort($paths);

        static::assertSame(
            ['https/a/news/index.html', 'https/a/news/index~' . str_repeat('a', times: 40) . '.html'],
            $paths,
        );
    }

    #[Test]
    public function saysWhichPagesExist(): void
    {
        $this->put('https/a/news/index.html');
        $scan = new CacheFolderScan($this->root);

        static::assertSame([true, false], [
            $scan->exists('https/a/news/index.html'),
            $scan->exists('https/a/x/index.html'),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function throwsWhenATemporaryFileCantBeDeleted(): void
    {
        $this->put('locked/index.html.abc.tmp', mtime: 1_000);
        chmod("{$this->root}/locked", permissions: 0o555);

        try {
            $this->expectException(StorageException::class);
            (new CacheFolderScan($this->root))->deleteTemporaries(new DateTimeImmutable('@2000'));
        } finally {
            chmod("{$this->root}/locked", permissions: 0o755);
        }
    }

    /**
     * @throws RandomException
     */
    #[Override]
    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/p-cache-scan-' . bin2hex(random_bytes(6));
        mkdir($this->root);
    }

    #[Override]
    protected function tearDown(): void
    {
        if (! is_dir($this->root)) {
            return;
        }

        /** @var SplFileInfo $entry */
        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($this->root);
    }

    private function put(string $path, ?int $mtime = null): void
    {
        $file   = "{$this->root}/{$path}";
        $folder = dirname($file);

        if (! is_dir($folder)) {
            mkdir($folder, recursive: true);
        }

        file_put_contents($file, data: 'x');

        if (null !== $mtime) {
            touch($file, $mtime);
        }
    }
}
