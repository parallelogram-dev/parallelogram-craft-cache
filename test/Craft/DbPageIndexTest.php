<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use DateTimeImmutable;
use Override;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\support\Dates;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

use function str_repeat;

/**
 * @internal
 */
#[CoversClass(DbPageIndex::class)]
#[UsesClass(Dates::class)]
#[Group('integration')]
#[Group('craft')]
final class DbPageIndexTest extends TestCase
{
    use UsesCraftAppTrait;

    private DbPageIndex $index;

    private int $siteId = 0;

    /**
     * @throws Throwable
     */
    #[Test]
    public function clearsEveryPage(): void
    {
        $this->index->record($this->page('news'), ['element::1']);
        $this->index->clear();

        static::assertSame([], $this->index->all());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsASitesPages(): void
    {
        $this->index->record($this->page('news'), ['element::1']);

        static::assertEquals([[$this->page('news')], []], [
            $this->index->forSite($this->siteId),
            $this->index->forSite(999),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsPagesByAnyOfTheirTags(): void
    {
        $this->index->record($this->page('news'), ['element::1', 'element::2']);
        $this->index->record($this->page('about'), ['element::2']);
        $this->index->record($this->page('contact'), []);

        static::assertEquals(
            [[$this->page('news')], [$this->page('news'), $this->page('about')]],
            [$this->index->forTags(['element::1']), $this->index->forTags(['element::2', 'element::9'])],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsPagesByTheirLongTagsToo(): void
    {
        $long = str_repeat('x', times: 300);
        $this->index->record($this->page('news'), [$long]);

        static::assertEquals([$this->page('news')], $this->index->forTags([$long]));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function knowsNoOldestPageWhenNothingIsCached(): void
    {
        static::assertNull($this->index->oldest());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function knowsWhenPagesWereRendered(): void
    {
        $this->index->record($this->page('news'), []);
        $this->index->record($this->page('about'), []);
        Craft::$app->getDb()
            ->createCommand()
            ->update(
                DbPageIndex::PAGES,
                ['dateCreated' => '2026-01-01 00:00:00'],
                ['path' => 'https/a/news/index.html'],
            )
            ->execute();

        static::assertEquals(
            [new DateTimeImmutable('2026-01-01T00:00:00+00:00'), [$this->page('news')]],
            [$this->index->oldest(), $this->index->olderThan(new DateTimeImmutable('2026-06-01T00:00:00+00:00'))],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function removesPagesWithTheirTags(): void
    {
        $this->index->record($this->page('news'), ['element::1']);
        $this->index->record($this->page('about'), ['element::1']);
        $this->index->remove([$this->page('news')]);

        static::assertEquals([$this->page('about')], $this->index->forTags(['element::1']));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function replacesAPagesEarlierRecordAndTags(): void
    {
        $this->index->record($this->page('news'), ['element::1']);
        $this->index->record($this->page('news'), ['element::3']);

        static::assertEquals(
            [[], [$this->page('news')], [$this->page('news')]],
            [$this->index->forTags(['element::1']), $this->index->forTags(['element::3']), $this->index->all()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->index  = new DbPageIndex();
        $this->siteId = (int) Craft::$app->getSites()->getPrimarySite()->id;
        $this->index->clear();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }

    private function page(string $name): CachedPage
    {
        return new CachedPage("https/a/{$name}/index.html", "https://a/{$name}", $this->siteId);
    }
}
