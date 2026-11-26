<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Integration\store;

use FilesystemIterator;
use Override;
use parallelogram\cache\store\PageFiles;
use parallelogram\cache\store\StorageException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;

use function bin2hex;
use function chmod;
use function file_put_contents;
use function glob;
use function is_dir;
use function mkdir;
use function random_bytes;
use function rmdir;
use function sys_get_temp_dir;
use function unlink;

/**
 * Against a real folder in the system's temporary directory, removed after
 * each test.
 *
 * @internal
 */
#[CoversClass(PageFiles::class)]
#[Group('integration')]
final class PageFilesTest extends TestCase
{
    private string $root = '';

    /**
     * @throws Throwable
     */
    #[Test]
    public function clearsNothingWhenTheFolderIsMissing(): void
    {
        $this->files()->clear();

        static::assertFalse(is_dir($this->root));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function clearsTheWholeFolder(): void
    {
        $this->files()->write('a/b/index.html', contents: 'B');
        $this->files()->writeMarker('2.3.7');
        $this->files()->clear();

        static::assertFalse(is_dir($this->root));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesAPageAndIgnoresOneAlreadyGone(): void
    {
        $this->files()->write('a/index.html', contents: 'A');
        $this->files()->delete('a/index.html');
        $this->files()->delete('a/index.html');

        static::assertNull($this->files()->read('a/index.html'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTheBuildMarker(): void
    {
        static::assertNull($this->files()->readMarker());

        $this->files()->writeMarker("2.3.7\n");

        static::assertSame('2.3.7', $this->files()->readMarker());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesNoTemporaryFileBehind(): void
    {
        $this->files()->write('https/example.test/index.html', contents: '<p>Home</p>');
        $this->files()->write('https/example.test/index.html', contents: '<p>Home again</p>');

        static::assertSame(
            ["{$this->root}/https/example.test/index.html"],
            glob("{$this->root}/https/example.test/*"),
        );
    }

    #[Test]
    public function readsNothingForAMissingPage(): void
    {
        static::assertNull($this->files()->read('https/example.test/missing/index.html'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsNothingFromAPageThatCantBeOpened(): void
    {
        $this->files()->write('a/index.html', contents: 'A');
        chmod("{$this->root}/a/index.html", permissions: 0o000);

        static::assertNull($this->files()->read('a/index.html'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsAFolderThatCantBeWritten(): void
    {
        mkdir($this->root);
        file_put_contents("{$this->root}/a", data: 'a file where a folder should be');

        $this->expectException(StorageException::class);
        $this->expectExceptionMessage('mkdir()');

        $this->files()->write('a/index.html', contents: 'A');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function writesAPageAndReadsItBack(): void
    {
        $this->files()->write('https/example.test/news/index.html', contents: '<p>News</p>');

        static::assertSame('<p>News</p>', $this->files()->read('https/example.test/news/index.html'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function writesAPageIntoAFolderThatAlreadyExists(): void
    {
        $this->files()->write('https/example.test/news/index.html', contents: '<p>News</p>');
        $this->files()->write('https/example.test/news/index.html', contents: '<p>Newer</p>');

        static::assertSame('<p>Newer</p>', $this->files()->read('https/example.test/news/index.html'));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/p-cache-' . bin2hex(random_bytes(6));
    }

    #[Override]
    protected function tearDown(): void
    {
        if (! is_dir($this->root)) {
            return;
        }

        chmod($this->root, permissions: 0o755);

        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            if (! $entry instanceof SplFileInfo) {
                continue;
            }

            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($this->root);
    }

    private function files(): PageFiles
    {
        return new PageFiles($this->root);
    }
}
