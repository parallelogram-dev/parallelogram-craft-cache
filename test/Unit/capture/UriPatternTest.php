<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\capture;

use parallelogram\cache\capture\UriPattern;
use parallelogram\cache\capture\UriPatternKind;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(UriPattern::class)]
#[UsesClass(UriPatternKind::class)]
#[Group('unit')]
final class UriPatternTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string, string, bool}>
     */
    public static function provideMatches(): array
    {
        return [
            'star matches everything' => ['*', '', 'site', '', true],
            'anywhere in the URI'     => ['news', '', 'site', 'about/news/2026', true],
            'anchored'                => ['^news', '', 'site', 'about/news', false],
            'hash in a pattern'       => ['a#b', '', 'site', 'a#b', true],
            'for this site'           => ['.*', 'site', 'site', 'x', true],
            'for another site'        => ['.*', 'other', 'site', 'x', false],
        ];
    }

    #[Test]
    public function knowsWhichPatternsCompile(): void
    {
        static::assertSame([true, false], [UriPattern::compiles('^news/\d+'), UriPattern::compiles('news(')]);
    }

    #[DataProvider('provideMatches')]
    #[Test]
    public function matchesUrisLikeBlitz(
        string $pattern,
        string $patternSite,
        string $siteUid,
        string $uri,
        bool $expected,
    ): void {
        static::assertSame($expected, (new UriPattern($pattern, $patternSite))->matches($siteUid, $uri));
    }
}
