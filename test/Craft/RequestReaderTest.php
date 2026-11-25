<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use parallelogram\cache\capture\Location;
use parallelogram\cache\capture\RequestKind;
use parallelogram\cache\craft\RequestReader;
use parallelogram\cache\test\Trait\StubsRequestsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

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
}
