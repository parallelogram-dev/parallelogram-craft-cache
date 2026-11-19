<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\sweep;

use DateTimeImmutable;
use Override;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\sweep\OrphanCleaner;
use parallelogram\cache\sweep\OrphanResult;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_keys;
use function array_map;

/**
 * @internal
 */
#[CoversClass(OrphanCleaner::class)]
#[CoversClass(OrphanResult::class)]
#[UsesClass(CachedPage::class)]
#[Group('unit')]
final class OrphanCleanerTest extends TestCase
{
    private InMemoryPageFiles $files;

    private InMemoryPageIndex $index;

    /**
     * @throws Throwable
     */
    #[Test]
    public function dropsRowsWithoutFilesAndFilesWithoutRows(): void
    {
        $this->index->record(new CachedPage('news/index.html', 'https://a/news', 1), []);
        $this->index->record(new CachedPage('gone/index.html', 'https://a/gone', 1), []);
        $this->files->write('news/index.html', contents: 'news');
        $this->files->write('stray/index.html', contents: 'stray');
        $this->files->temporaries = 2;

        $result = (new OrphanCleaner($this->index, $this->files, $this->files))->clean(new DateTimeImmutable());

        static::assertEquals(
            [
                new OrphanResult(
                    rows: 1,
                    files: 1,
                    temporaries: 2,
                ),
                ['news/index.html'],
                ['news/index.html'],
            ],
            [
                $result,
                array_keys($this->files->files),
                array_map(static fn(CachedPage $page): string => $page->path, $this->index->all()),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesAMatchingIndexAndFolderAlone(): void
    {
        $this->index->record(new CachedPage('news/index.html', 'https://a/news', 1), []);
        $this->files->write('news/index.html', contents: 'news');

        static::assertEquals(
            new OrphanResult(
                rows: 0,
                files: 0,
                temporaries: 0,
            ),
            (new OrphanCleaner($this->index, $this->files, $this->files))->clean(new DateTimeImmutable()),
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->files = new InMemoryPageFiles();
        $this->index = new InMemoryPageIndex();
    }
}
