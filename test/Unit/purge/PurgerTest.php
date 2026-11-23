<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\purge;

use Override;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\purge\PurgeScope;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_keys;
use function count;

/**
 * @internal
 */
#[CoversClass(Purger::class)]
#[UsesClass(PurgeScope::class)]
#[CoversClass(CachedPage::class)]
#[Group('unit')]
final class PurgerTest extends TestCase
{
    private InMemoryPageFiles $files;

    private InMemoryPageIndex $index;

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesAWholeSiteOnceEvenWhenATagAlsoMatches(): void
    {
        $urls = $this->purger()->tags(['p::site:1', 'element::2']);

        static::assertSame([['https://example.test/home', 'https://example.test/news'], 1], [
            $urls,
            count($this->index->all()),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesEverythingForATagThatMeansEverything(): void
    {
        static::assertSame([3, true, []], [
            count($this->purger()->tags(['global'])),
            $this->files->cleared,
            $this->index->all(),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesNothingForNoPages(): void
    {
        static::assertSame([[], 3], [$this->purger()->pages([]), count($this->index->all())]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesNothingWhenNoPageCarriesTheTags(): void
    {
        static::assertSame([[], 3], [$this->purger()->tags(['element::99']), count($this->index->all())]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesParticularPages(): void
    {
        $news = new CachedPage('news/index.html', 'https://example.test/news', 1);

        static::assertSame([['https://example.test/news'], ['home/index.html', 'fr/index.html'], 2], [
            $this->purger()->pages([$news]),
            array_keys($this->files->files),
            count($this->index->all()),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesThePagesCarryingAnInvalidatedTag(): void
    {
        $urls = $this->purger()->tags(['element::1']);

        static::assertSame(
            [['https://example.test/home', 'https://example.test/fr'], ['news/index.html']],
            [$urls, array_keys($this->files->files)],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function discardsTheBuildMarkerWithTheCacheWhenCachingStops(): void
    {
        $this->files->writeMarker('build-7');

        static::assertSame([3, null, []], [
            count($this->purger()->discard()),
            $this->files->marker,
            $this->index->all(),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTheBuildMarkerWhenPurgingEverything(): void
    {
        $this->files->writeMarker('build-7');
        $this->purger()->all();

        static::assertSame(['build-7', []], [$this->files->marker, $this->files->files]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesNoBuildMarkerWhenNoneWasWritten(): void
    {
        $this->purger()->all();

        static::assertNull($this->files->marker);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->files = new InMemoryPageFiles();
        $this->index = new InMemoryPageIndex();

        foreach ([
            ['home', 1, ['element::1']],
            ['news', 1, ['element::2', 'element::3']],
            ['fr', 2, ['element::1']],
        ] as [$path, $siteId, $tags]) {
            $this->files->write("{$path}/index.html", contents: '<p>Page</p>');
            $this->index->record(new CachedPage("{$path}/index.html", "https://example.test/{$path}", $siteId), $tags);
        }
    }

    private function purger(): Purger
    {
        return new Purger($this->index, $this->files, everythingTags: ['global']);
    }
}
