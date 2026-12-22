<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use craft\models\Site;
use Override;
use parallelogram\cache\capture\HostRules;
use parallelogram\cache\capture\PagePlanner;
use parallelogram\cache\capture\QueryRules;
use parallelogram\cache\capture\UriPattern;
use parallelogram\cache\capture\UriRules;
use parallelogram\cache\craft\Capture;
use parallelogram\cache\craft\PageRequests;
use parallelogram\cache\dynamic\CsrfTokenScan;
use parallelogram\cache\dynamic\PageWarnings;
use parallelogram\cache\store\Stamp;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use parallelogram\cache\test\Trait\StubsRequestsTrait;
use parallelogram\craftkit\testing\InMemoryTagCollector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(PageRequests::class)]
#[Group('integration')]
#[Group('craft')]
final class PageRequestsTest extends TestCase
{
    use StubsRequestsTrait;

    private Capture $capture;

    private InMemoryPageFiles $files;

    private static function site(): Site
    {
        return new Site(['id' => 3, 'uid' => 'site-uid']);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function answersAHeadRequestWithoutStoringOne(): void
    {
        $request = self::stubRequest(facts: ['fakeMethod' => 'HEAD']);

        static::assertSame([null, false], [
            $this->requests()->start($request, self::site()),
            $this->capture->isCapturing(),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function capturesAgainOverAPageFromAnEarlierBuild(): void
    {
        $this->files->write(
            'https/example.test/news/index.html',
            contents: '<p>News</p><!-- Cached by Parallelogram Cache, build 6 -->',
        );

        static::assertSame(
            [null, true],
            [$this->requests()->start(self::stubRequest(), self::site()), $this->capture->isCapturing()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function neitherServesNorCapturesAnExcludedPage(): void
    {
        static::assertSame(
            [null, false],
            [$this->requests()->start(self::stubRequest('private/area'), self::site()), $this->capture->isCapturing()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function neitherServesNorCapturesForALoggedInVisitor(): void
    {
        $request = self::stubRequest(facts: ['fakeCookies' => self::cookies('bypass')]);

        static::assertSame([null, false], [
            $this->requests()->start($request, self::site()),
            $this->capture->isCapturing(),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function neitherServesNorStoresAPageForAHostTheSiteDoesNotOwn(): void
    {
        $this->files->write(
            'https/example.test/news/index.html',
            contents: '<p>News</p><!-- Cached by Parallelogram Cache, build 7 -->',
        );

        static::assertSame([null, false], [
            $this->requests(new HostRules(['other.test']))->start(self::stubRequest(), self::site()),
            $this->capture->isCapturing(),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function servesACurrentCachedPage(): void
    {
        $this->files->write(
            'https/example.test/news/index.html',
            contents: '<p>News</p><!-- Cached by Parallelogram Cache, build 7 -->',
        );

        static::assertSame(
            ['<p>News</p><!-- Cached by Parallelogram Cache, build 7 -->', false],
            [$this->requests()->start(self::stubRequest(), self::site()), $this->capture->isCapturing()],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->files   = new InMemoryPageFiles();
        $this->capture = new Capture(
            new InMemoryTagCollector(),
            $this->files,
            new InMemoryPageIndex(),
            new Stamp('7'),
            new PageWarnings(new CsrfTokenScan('CRAFT_CSRF_TOKEN'), static function (string $_message): void {}),
        );
    }

    private function requests(HostRules $hosts = new HostRules()): PageRequests
    {
        return new PageRequests(
            new PagePlanner(
                new UriRules([new UriPattern('*')], [new UriPattern('^private')]),
                new QueryRules(),
                $hosts,
            ),
            $this->files,
            new Stamp('7'),
            $this->capture,
            bypassCookie: 'bypass',
        );
    }
}
