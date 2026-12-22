<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\capture;

use parallelogram\cache\capture\HostRules;
use parallelogram\cache\capture\Location;
use parallelogram\cache\capture\PagePlanner;
use parallelogram\cache\capture\PlannedPage;
use parallelogram\cache\capture\QueryDecision;
use parallelogram\cache\capture\QueryRules;
use parallelogram\cache\capture\UriPattern;
use parallelogram\cache\capture\UriPatternKind;
use parallelogram\cache\capture\UriRules;
use parallelogram\cache\support\Lists;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function sha1;

/**
 * @internal
 */
#[CoversClass(PagePlanner::class)]
#[CoversClass(PlannedPage::class)]
#[UsesClass(Location::class)]
#[UsesClass(HostRules::class)]
#[UsesClass(QueryDecision::class)]
#[UsesClass(QueryRules::class)]
#[UsesClass(UriPattern::class)]
#[UsesClass(UriPatternKind::class)]
#[UsesClass(UriRules::class)]
#[UsesClass(Lists::class)]
#[Group('unit')]
final class PagePlannerTest extends TestCase
{
    /**
     * @return array<string, array{Location}>
     */
    public static function provideUnsafeLocations(): array
    {
        return [
            'empty host'        => [new Location('https', '', 'about')],
            'host with a slash' => [new Location('https', 'a/b', 'about')],
            'host with dots'    => [new Location('https', '..', 'about')],
            'empty segment'     => [new Location('https', 'example.test', 'a//b')],
            'dot segment'       => [new Location('https', 'example.test', 'a/./b')],
            'parent segment'    => [new Location('https', 'example.test', 'a/../b')],
            'NUL byte'          => [new Location('https', 'example.test', "a/b\0c")],
        ];
    }

    private static function planner(): PagePlanner
    {
        return new PagePlanner(
            new UriRules([new UriPattern('*')], [new UriPattern('^private')]),
            new QueryRules(['page'], ['utm_*']),
        );
    }

    #[Test]
    public function keepsTheHomePageAtTheHostsRoot(): void
    {
        static::assertEquals(
            new PlannedPage('https/example.test/index.html', 'https://example.test/'),
            self::planner()->plan(new Location('https', 'example.test', ''), siteUid: 'site'),
        );
    }

    #[Test]
    public function placesAPageUnderItsSchemeHostAndPath(): void
    {
        static::assertEquals(
            new PlannedPage('https/example.test/projects/church/index.html', 'https://example.test/projects/church'),
            self::planner()->plan(new Location('https', 'example.test', 'projects/church', [
                'utm_source' => 'x',
            ]), siteUid: 'site'),
        );
    }

    #[Test]
    public function placesAQueryVariantInItsOwnHashedFile(): void
    {
        static::assertEquals(
            new PlannedPage(
                'http/example.test/news/index~' . sha1('page=2') . '.html',
                'http://example.test/news?page=2',
            ),
            self::planner()->plan(new Location('http', 'example.test', 'news', ['page' => '2']), siteUid: 'site'),
        );
    }

    #[Test]
    public function refusesAHostTheSiteDoesNotOwn(): void
    {
        $planner = new PagePlanner(
            new UriRules([new UriPattern('*')], []),
            new QueryRules(),
            new HostRules(['example.test']),
        );

        static::assertSame(
            [null, null, true],
            [
                $planner->plan(new Location('https', 'rt.cindy.cat', 'swimmers'), siteUid: 'site'),
                $planner->plan(new Location('https', 'example.test.', 'swimmers'), siteUid: 'site'),
                null !== $planner->plan(new Location('https', 'example.test', 'swimmers'), siteUid: 'site'),
            ],
        );
    }

    #[Test]
    public function refusesAnExcludedUri(): void
    {
        static::assertNull(
            self::planner()->plan(new Location('https', 'example.test', 'private/area'), siteUid: 'site'),
        );
    }

    #[Test]
    public function refusesAnUnknownQueryParameter(): void
    {
        static::assertNull(
            self::planner()->plan(new Location('https', 'example.test', 'news', ['q' => 'chairs']), siteUid: 'site'),
        );
    }

    #[DataProvider('provideUnsafeLocations')]
    #[Test]
    public function refusesLocationsThatCouldLeaveTheCacheFolder(Location $location): void
    {
        static::assertNull(self::planner()->plan($location, siteUid: 'site'));
    }
}
