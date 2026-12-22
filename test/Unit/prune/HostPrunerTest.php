<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\prune;

use Override;
use parallelogram\cache\capture\HostRules;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\prune\HostPruner;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\support\Lists;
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
#[CoversClass(HostPruner::class)]
#[UsesClass(HostRules::class)]
#[UsesClass(Purger::class)]
#[UsesClass(CachedPage::class)]
#[UsesClass(Lists::class)]
#[Group('unit')]
final class HostPrunerTest extends TestCase
{
    private InMemoryPageFiles $files;

    private InMemoryPageIndex $index;

    /**
     * @return array<string, array{string}>
     */
    public static function provideForeignHostUrls(): array
    {
        return [
            'another domain'  => ['https://rt.cindy.cat/swimmers'],
            'trailing dot'    => ['https://a.test./'],
            'unlisted prefix' => ['https://www.a.test/news'],
        ];
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideForeignHostUrls')]
    #[Test]
    public function deletesPagesStoredUnderAHostTheSiteDoesNotOwn(string $url): void
    {
        $this->store($url);

        static::assertSame([[$url], [], false], [
            $this->pruner(['a.test'])->prune(),
            $this->storedUrls(),
            $this->files->exists($url),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsEverythingWhenNoHostIsKnown(): void
    {
        $this->store('https://anything.test/');

        static::assertSame([], $this->pruner([])->prune());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsPagesOfTheSitesOwnHosts(): void
    {
        $this->store('https://a.test/news');
        $this->store('http://b.test/news');

        static::assertSame([[], ['https://a.test/news', 'http://b.test/news']], [
            $this->pruner(['a.test', 'b.test'])->prune(),
            $this->storedUrls(),
        ]);
    }

    #[Override]
    protected function setUp(): void
    {
        $this->files = new InMemoryPageFiles();
        $this->index = new InMemoryPageIndex();
    }

    /**
     * @param list<string> $hosts
     */
    private function pruner(array $hosts): HostPruner
    {
        return new HostPruner($this->index, new Purger($this->index, $this->files), new HostRules($hosts));
    }

    /**
     * @throws Throwable
     */
    private function store(string $url): void
    {
        $this->files->write($url, contents: '<p>Hi</p>');
        $this->index->record(new CachedPage($url, $url, siteId: 1), []);
    }

    /**
     * @return list<string>
     */
    private function storedUrls(): array
    {
        return array_map(static fn(CachedPage $page): string => $page->url, $this->index->all());
    }
}
