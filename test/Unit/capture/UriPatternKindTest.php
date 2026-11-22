<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\capture;

use parallelogram\cache\capture\UriPattern;
use parallelogram\cache\capture\UriPatternKind;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(UriPatternKind::class)]
#[CoversClass(UriPattern::class)]
#[Group('unit')]
final class UriPatternKindTest extends TestCase
{
    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function provideWildcards(): array
    {
        return [
            'everything'              => ['*', 'about/team', true],
            'every page'              => ['/*', 'about/team', true],
            'under a path'            => ['/shop/*', 'shop/chairs/eames', true],
            'not a longer name'       => ['/shop/*', 'shopping', false],
            'the home page'           => ['/', '', true],
            'only the home page'      => ['/', 'about', false],
            'an exact page'           => ['/cart', 'cart', true],
            'not part of a page'      => ['/cart', 'my/cart', false],
            'dots are literal'        => ['/a.b', 'axb', false],
            'without a leading slash' => ['news/*', 'news/2026', true],
        ];
    }

    #[Test]
    public function compilesAnyWildcardOfValidText(): void
    {
        static::assertSame(
            [true, false],
            [
                UriPattern::compiles('/news(/*', UriPatternKind::Wildcard),
                UriPattern::compiles("/\xff", UriPatternKind::Wildcard),
            ],
        );
    }

    #[Test]
    public function keepsRegularExpressionsAsTheyAreBesidesTheDelimiter(): void
    {
        static::assertSame(
            ['^news/a\\#b', '.*'],
            [UriPatternKind::Regex->regex('^news/a#b'), UriPatternKind::Regex->regex('*')],
        );
    }

    #[DataProvider('provideWildcards')]
    #[Test]
    public function matchesWildcardsAgainstTheWholeAddress(string $pattern, string $uri, bool $expected): void
    {
        static::assertSame(
            $expected,
            (new UriPattern($pattern, kind: UriPatternKind::Wildcard))->matches(
                siteUid: 'site',
                uri: $uri,
            ),
        );
    }
}
