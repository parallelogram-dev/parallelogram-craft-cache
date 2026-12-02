<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\web\UrlManager;
use Override;
use parallelogram\cache\capture\Location;
use parallelogram\cache\capture\RequestKind;
use parallelogram\cache\craft\RequestReader;
use parallelogram\cache\test\TestAsset\Fake\RoutedEntry;
use parallelogram\cache\test\Trait\StubsRequestsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Exception;

/**
 * @internal
 */
#[CoversClass(RequestReader::class)]
#[Group('integration')]
#[Group('craft')]
final class RequestReaderTest extends TestCase
{
    use StubsRequestsTrait;

    /**
     * @return array<string, array{string, string, int, string}>
     */
    public static function provideBasePaths(): array
    {
        return [
            'no base path'               => ['', 'news', 1, 'news'],
            'slash only'                 => ['/', 'news', 1, 'news'],
            'language folder'            => ['/en', 'news', 1, 'en/news'],
            'language folder, no slash'  => ['en', 'news', 1, 'en/news'],
            'trailing slash on the base' => ['/zh/', 'news/today', 1, 'zh/news/today'],
            'home page of the site'      => ['/en', '', 1, 'en'],
            'later page of a listing'    => ['/zh', 'news', 3, 'zh/news/p3'],
            'nested base path'           => ['/au/en', 'news', 1, 'au/en/news'],
        ];
    }

    /**
     * @return array<string, array{string, int, bool}>
     */
    public static function provideMatchedPaths(): array
    {
        return [
            'own spelling'             => ['news', 1, true],
            'upper case'               => ['NEWS', 1, false],
            'later page'               => ['news', 69, true],
            'later page in upper case' => ['NEWS', 69, false],
            'one letter in upper case' => ['newS', 2, false],
        ];
    }

    /**
     * @return array<string, array{string, int, string, string}>
     */
    public static function providePaginatedPaths(): array
    {
        return [
            'first page'              => ['news', 1, 'p', 'news'],
            'later page'              => ['news', 2, 'p', 'news/p2'],
            'nested section'          => ['news/today', 12, 'p', 'news/today/p12'],
            'paged home page'         => ['', 3, 'p', 'p3'],
            'segment-style trigger'   => ['news', 4, 'page/', 'news/page/4'],
            'query-string pagination' => ['news', 5, '?page=', 'news'],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function providePreviewFacts(): array
    {
        return [
            'ordinary'      => [[], false],
            'preview'       => [['flags' => ['preview' => true]], true],
            'token'         => [['flags' => ['hadToken' => true]], true],
            'preview param' => [['fakePreviewParam' => 'abc'], true],
        ];
    }

    /**
     * @return array<string, array{int|null}>
     */
    public static function provideStandardOrMissingPorts(): array
    {
        return [
            'no port in the Host header' => [null],
            'port 80 named'              => [80],
            'port 443 named'             => [443],
        ];
    }

    /**
     * @throws Exception When Craft's URL manager isn't its own.
     */
    private static function urlManager(): UrlManager
    {
        $urlManager = Craft::$app->getUrlManager();

        return $urlManager instanceof UrlManager ? $urlManager : throw new Exception('Craft has no web URL manager.');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function buildsTheAbsoluteUrlWithTheBasePath(): void
    {
        static::assertSame(
            'https://example.test/en/news',
            RequestReader::location(self::stubRequest('news'), basePath: '/en')->url(),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsANonStandardPortWithTheHost(): void
    {
        static::assertEquals(
            new Location('http', 'example.test_8080', ''),
            RequestReader::location(self::stubRequest('', facts: ['fakePort' => 8080, 'flags' => ['secure' => false]])),
        );
    }

    /**
     * Craft strips the page segment from the path it routes with, so without
     * putting it back every page of a listing would share one cached file.
     *
     * @throws Throwable
     */
    #[DataProvider('providePaginatedPaths')]
    #[Test]
    public function keepsThePageSegmentInThePath(string $path, int $pageNum, string $trigger, string $expected): void
    {
        static::assertSame(
            $expected,
            RequestReader::location(self::stubRequest($path, facts: ['fakePageNum' => $pageNum]), $trigger)->path,
        );
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideStandardOrMissingPorts')]
    #[Test]
    public function leavesTheHostAloneWithoutANonStandardPortInTheHostHeader(?int $port): void
    {
        static::assertSame(
            'example.test',
            RequestReader::location(self::stubRequest('', facts: [
                'fakePort' => $port,
                'flags'    => ['secure' => false],
            ]))->host,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function passesAnySpellingWhenNoElementMatched(): void
    {
        self::urlManager()->setMatchedElement(false);

        static::assertTrue(RequestReader::isCanonical(self::stubRequest('NEWS'), pageTrigger: 'p'));
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideMatchedPaths')]
    #[Test]
    public function passesOnlyTheMatchedElementsOwnSpelling(string $path, int $pageNum, bool $expected): void
    {
        self::urlManager()->setMatchedElement(new RoutedEntry(['uri' => 'news']));

        static::assertSame(
            $expected,
            RequestReader::isCanonical(self::stubRequest($path, facts: ['fakePageNum' => $pageNum]), pageTrigger: 'p'),
        );
    }

    /**
     * Two sites that differ only in the path of their base URL (`/en`, `/zh`)
     * route the same relative path, so without the base path in front they
     * would share one cached file and each would be served the other's page.
     *
     * @throws Throwable
     */
    #[DataProvider('provideBasePaths')]
    #[Test]
    public function putsTheSitesBasePathInFrontOfThePath(
        string $basePath,
        string $path,
        int $pageNum,
        string $expected,
    ): void {
        static::assertSame(
            $expected,
            RequestReader::location(
                self::stubRequest($path, facts: ['fakePageNum' => $pageNum]),
                pageTrigger: 'p',
                basePath: $basePath,
            )->path,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function readsTheLocationWithALowerCaseHost(): void
    {
        static::assertEquals(
            new Location('https', 'example.test', 'news/today', ['page' => '2']),
            RequestReader::location(self::stubRequest('/news/today/', ['page' => '2'])),
        );
    }

    #[Test]
    public function readsTheRequestKind(): void
    {
        static::assertEquals(
            new RequestKind('HEAD', true, false, false, true),
            RequestReader::kind(
                self::stubRequest(facts: ['fakeMethod' => 'HEAD', 'fakeCookies' => self::cookies('bypass')]),
                bypassCookie: 'bypass',
            ),
        );
    }

    /**
     * @param array<string, mixed> $facts
     */
    #[DataProvider('providePreviewFacts')]
    #[Test]
    public function treatsPreviewsTokensAndPreviewParamsAsPreviews(array $facts, bool $isPreview): void
    {
        static::assertSame(
            $isPreview,
            RequestReader::kind(self::stubRequest(facts: $facts), bypassCookie: 'b')->isPreview,
        );
    }

    /**
     * @throws Exception
     */
    #[Override]
    protected function tearDown(): void
    {
        self::urlManager()->setMatchedElement(false);
    }
}
