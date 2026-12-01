<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\capture;

use parallelogram\cache\capture\CanonicalPath;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(CanonicalPath::class)]
#[Group('unit')]
final class CanonicalPathTest extends TestCase
{
    /**
     * @return array<string, array{string, string|null}>
     */
    public static function providePageTriggers(): array
    {
        return [
            'path segment'           => ['p', null],
            'query string'           => ['?page=', 'page'],
            'query string, no equal' => ['?pg', 'pg'],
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
            'leading slash trigger'   => ['news', 4, '/page/', 'news/page/4'],
            'query-string pagination' => ['news', 5, '?page=', 'news'],
        ];
    }

    /**
     * @return array<string, array{string, string|null, int, string, bool}>
     */
    public static function provideRequestPaths(): array
    {
        return [
            'no matched element'             => ['NEWS', null, 1, 'p', true],
            'same spelling'                  => ['news', 'news', 1, 'p', true],
            'upper case'                     => ['NEWS', 'news', 1, 'p', false],
            'mixed case in a nested URI'     => ['news/Today', 'news/today', 1, 'p', false],
            'later page'                     => ['news/p69', 'news', 69, 'p', true],
            'later page in upper case'       => ['NEWS/p69', 'news', 69, 'p', false],
            'home page'                      => ['', '__home__', 1, 'p', true],
            'paged home page'                => ['p3', '__home__', 3, 'p', true],
            'element URI in mixed case'      => ['About-Us', 'About-Us', 1, 'p', true],
            'lower case of a mixed-case URI' => ['about-us', 'About-Us', 1, 'p', false],
            'paged by query string'          => ['news', 'news', 5, '?page=', true],
            'segment-style trigger'          => ['news/page/4', 'news', 4, 'page/', true],
        ];
    }

    /**
     * @return array<string, array{string, string, array{string, int}}>
     */
    public static function provideStoredPaths(): array
    {
        return [
            'no page segment'         => ['news', 'p', ['news', 1]],
            'later page'              => ['news/p69', 'p', ['news', 69]],
            'paged home page'         => ['p3', 'p', ['', 3]],
            'segment-style trigger'   => ['news/page/4', 'page/', ['news', 4]],
            'trigger inside a word'   => ['news/top10', 'p', ['news/top10', 1]],
            'paged by query string'   => ['news/p2', '?page=', ['news/p2', 1]],
            'upper case page segment' => ['news/P2', 'p', ['news/P2', 1]],
            'upper case path, paged'  => ['NEWS/p2', 'p', ['NEWS', 2]],
            'home page, no page'      => ['', 'p', ['', 1]],
        ];
    }

    #[DataProvider('provideRequestPaths')]
    #[Test]
    public function acceptsOnlyTheElementsOwnSpelling(
        string $path,
        ?string $elementUri,
        int $pageNum,
        string $pageTrigger,
        bool $expected,
    ): void {
        static::assertSame($expected, (new CanonicalPath($pageTrigger))->isCanonical($path, $elementUri, $pageNum));
    }

    #[DataProvider('providePageTriggers')]
    #[Test]
    public function namesTheQueryParameterOnlyForQueryStringPagination(string $pageTrigger, ?string $expected): void
    {
        static::assertSame($expected, (new CanonicalPath($pageTrigger))->queryParam());
    }

    #[DataProvider('providePaginatedPaths')]
    #[Test]
    public function putsThePageSegmentBack(string $path, int $pageNum, string $pageTrigger, string $expected): void
    {
        static::assertSame($expected, (new CanonicalPath($pageTrigger))->paged($path, $pageNum));
    }

    /**
     * @param array{string, int} $expected
     */
    #[DataProvider('provideStoredPaths')]
    #[Test]
    public function splitsThePageSegmentOffAsCraftDoes(string $path, string $pageTrigger, array $expected): void
    {
        static::assertSame($expected, (new CanonicalPath($pageTrigger))->split($path));
    }
}
