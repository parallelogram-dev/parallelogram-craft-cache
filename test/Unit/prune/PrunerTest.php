<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\prune;

use Override;
use parallelogram\cache\capture\CanonicalPath;
use parallelogram\cache\capture\QueryDecision;
use parallelogram\cache\capture\QueryRules;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\prune\Pruner;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\support\Lists;
use parallelogram\cache\test\TestAsset\Fake\InMemoryElementUris;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_map;

/**
 * @internal
 */
#[CoversClass(Pruner::class)]
#[UsesClass(CanonicalPath::class)]
#[UsesClass(QueryRules::class)]
#[UsesClass(QueryDecision::class)]
#[UsesClass(Purger::class)]
#[UsesClass(CachedPage::class)]
#[UsesClass(Lists::class)]
#[Group('unit')]
final class PrunerTest extends TestCase
{
    private const int SITE = 1;

    private InMemoryPageFiles $files;

    private InMemoryPageIndex $index;

    /**
     * @return array<string, array{string}>
     */
    public static function provideCanonicalUrls(): array
    {
        return [
            'element page'             => ['https://a.test/news'],
            'element page, later page' => ['https://a.test/news/p69'],
            'home page'                => ['https://a.test/'],
            'paged home page'          => ['https://a.test/p2'],
            'mixed-case element URI'   => ['https://a.test/About-Us'],
            'custom route in any case' => ['https://a.test/Search'],
            'allowlisted query'        => ['https://a.test/news?sort=date'],
            'ignored query'            => ['https://a.test/news?utm_source=x'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideNonCanonicalUrls(): array
    {
        return [
            'upper case'                        => ['https://a.test/NEWS'],
            'upper case, later page'            => ['https://a.test/NEWS/p69'],
            'lower case of a mixed-case URI'    => ['https://a.test/about-us'],
            'query no longer allowlisted'       => ['https://a.test/news/p69?page=19'],
            'query no longer allowlisted, home' => ['https://a.test/?page=2'],
            'custom route with unknown query'   => ['https://a.test/search?q=x'],
        ];
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideNonCanonicalUrls')]
    #[Test]
    public function deletesPagesThatWouldntBeStoredToday(string $url): void
    {
        $this->store($url);

        static::assertSame([[$url], [], false], [
            $this->pruner()->prune(),
            $this->storedUrls(),
            $this->files->exists($url),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideCanonicalUrls')]
    #[Test]
    public function keepsPagesThatWouldBeStoredToday(string $url): void
    {
        $this->store($url);

        static::assertSame([[], [$url], true], [
            $this->pruner()->prune(),
            $this->storedUrls(),
            $this->files->exists($url),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function looksElementsUpOnThePagesOwnSite(): void
    {
        $this->index->record(new CachedPage('other/news', 'https://b.test/NEWS', siteId: 2), []);

        static::assertSame([], $this->pruner()->prune());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function prunesNothingFromAnEmptyCache(): void
    {
        static::assertSame([], $this->pruner()->prune());
    }

    #[Override]
    protected function setUp(): void
    {
        $this->files = new InMemoryPageFiles();
        $this->index = new InMemoryPageIndex();
    }

    private function pruner(): Pruner
    {
        return new Pruner(
            $this->index,
            new Purger($this->index, $this->files),
            new QueryRules(['sort'], ['utm_*']),
            new CanonicalPath('p'),
            new InMemoryElementUris([self::SITE => ['__home__', 'news', 'About-Us']]),
        );
    }

    /**
     * @throws Throwable
     */
    private function store(string $url): void
    {
        $this->files->write($url, contents: '<p>Hi</p>');
        $this->index->record(new CachedPage($url, $url, self::SITE), []);
    }

    /**
     * @return list<string>
     */
    private function storedUrls(): array
    {
        return array_map(static fn(CachedPage $page): string => $page->url, $this->index->all());
    }
}
