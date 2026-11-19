<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\sweep;

use DateTimeImmutable;
use Override;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\sweep\OrphanCleaner;
use parallelogram\cache\sweep\OrphanResult;
use parallelogram\cache\sweep\Sweeper;
use parallelogram\cache\sweep\SweepResult;
use parallelogram\cache\sweep\SweepWindow;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use parallelogram\cache\test\TestAsset\Fake\InMemorySweepState;
use parallelogram\cache\test\TestAsset\Fake\RecordingTimedEntries;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_map;

/**
 * @internal
 */
#[CoversClass(Sweeper::class)]
#[CoversClass(SweepResult::class)]
#[UsesClass(SweepWindow::class)]
#[UsesClass(OrphanCleaner::class)]
#[UsesClass(OrphanResult::class)]
#[UsesClass(Purger::class)]
#[UsesClass(CachedPage::class)]
#[Group('unit')]
final class SweeperTest extends TestCase
{
    private RecordingTimedEntries $entries;

    private InMemoryPageFiles $files;

    private InMemoryPageIndex $index;

    private InMemorySweepState $state;

    private static function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable("2026-11-20 {$time}:00");
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesPagesOlderThanTheMaxAge(): void
    {
        $this->cache('old', self::at('01:00'));
        $this->cache('new', self::at('11:00'));

        $result = $this->sweeper()->sweep(self::at('12:00'), agedBefore: self::at('06:00'));

        static::assertSame([['https://a/old'], ['new/index.html']], [
            $result->agedUrls,
            array_map(static fn(CachedPage $page): string => $page->path, $this->index->all()),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function looksBackToTheLastSweepForEntriesThatChanged(): void
    {
        $this->state->set(Sweeper::LAST_RUN, self::at('11:55'));

        $result = $this->sweeper()->sweep(self::at('12:00'), agedBefore: self::at('00:00'));

        static::assertEquals(
            [3, [[self::at('11:55'), self::at('12:00')]], self::at('12:00')],
            [$result->timedEntries, $this->entries->spans, $this->state->get(Sweeper::LAST_RUN)],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function looksBackToTheOldestPageOnTheFirstSweep(): void
    {
        $this->cache('home', self::at('09:00'));

        $this->sweeper()->sweep(self::at('12:00'), agedBefore: self::at('00:00'));

        static::assertEquals([[self::at('09:00'), self::at('12:00')]], $this->entries->spans);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function looksForNoEntriesWhenNothingIsCachedOnTheFirstSweep(): void
    {
        $result = $this->sweeper()->sweep(self::at('12:00'), agedBefore: self::at('00:00'));

        static::assertSame([0, []], [$result->timedEntries, $this->entries->spans]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function tidiesOrphansAtMostOnceAnHour(): void
    {
        $this->files->temporaries = 1;
        $sweeper                  = $this->sweeper();

        $first  = $sweeper->sweep(self::at('12:00'), agedBefore: self::at('00:00'))->orphans;
        $second = $sweeper->sweep(self::at('12:30'), agedBefore: self::at('00:00'))->orphans;
        $third  = $sweeper->sweep(self::at('13:01'), agedBefore: self::at('00:00'))->orphans;

        static::assertEquals(
            [
                new OrphanResult(
                    rows: 0,
                    files: 0,
                    temporaries: 1,
                ),
                null,
                new OrphanResult(0, 0, 0),
            ],
            [$first, $second, $third],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->entries = new RecordingTimedEntries(found: 3);
        $this->files   = new InMemoryPageFiles();
        $this->index   = new InMemoryPageIndex();
        $this->state   = new InMemorySweepState();
    }

    /**
     * @throws Throwable
     */
    private function cache(string $name, DateTimeImmutable $at): void
    {
        $this->files->write("{$name}/index.html", contents: $name);
        $this->index->recordAt(new CachedPage("{$name}/index.html", "https://a/{$name}", 1), [], $at);
    }

    private function sweeper(): Sweeper
    {
        return new Sweeper(
            $this->state,
            $this->entries,
            $this->index,
            new Purger($this->index, $this->files),
            new OrphanCleaner($this->index, $this->files, $this->files),
        );
    }
}
