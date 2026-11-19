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
