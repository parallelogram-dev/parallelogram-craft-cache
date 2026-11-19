<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Override;
use parallelogram\cache\craft\Purges;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\store\StorageException;
use parallelogram\cache\test\TestAsset\Fake\FailingPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function count;

/**
 * @internal
 */
#[CoversClass(Purges::class)]
#[Group('integration')]
#[Group('craft')]
final class PurgesTest extends TestCase
{
    private InMemoryPageIndex $index;

    /**
     * @var list<list<string>>
     */
    private array $purged = [];

    /**
     * @var list<list<string>>
     */
    private array $purgedBy = [];

    /**
     * @throws Throwable
     */
    #[Test]
    public function logsAPurgeThatCantDeleteFilesInsteadOfFailing(): void
    {
        $this->purges(new Purger($this->index, new FailingPageFiles(new StorageException('Disk full'))))->purge([
            'element::1',
        ]);

        static::assertSame([[], 1], [$this->purged, count($this->index->all())]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function passesOnNothingWhenNoPageWasPurged(): void
    {
        $this->purges(new Purger($this->index, new InMemoryPageFiles()))->purge(['element::2']);

        static::assertSame([], $this->purged);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function passesOnTheUrlsOfPurgedPages(): void
    {
        $this->purges(new Purger($this->index, new InMemoryPageFiles()))->purge(['element::1']);

        static::assertSame([[['https://a/']], [['element::1']]], [$this->purged, $this->purgedBy]);
    }

    #[Override]
    protected function setUp(): void
    {
        $this->index = new InMemoryPageIndex();
        $this->index->record(new CachedPage('a/index.html', 'https://a/', 1), ['element::1']);
    }

    private function purges(Purger $purger): Purges
    {
        return new Purges(
            static fn(): Purger => $purger,
            /**
             * @param list<string> $urls
             * @param list<string> $tags
             */
            function (array $urls, array $tags): void {
                $this->purged[]   = $urls;
                $this->purgedBy[] = $tags;
            },
        );
    }
}
