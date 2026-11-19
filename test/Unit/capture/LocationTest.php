<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\capture;

use parallelogram\cache\capture\Location;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Location::class)]
#[Group('unit')]
final class LocationTest extends TestCase
{
    #[Test]
    public function buildsAUrlWithoutAQueryString(): void
    {
        static::assertSame('https://example.test/about', (new Location('https', 'example.test', 'about'))->url());
    }

    #[Test]
    public function buildsAUrlWithTheGivenQueryString(): void
    {
        static::assertSame(
            'http://example.test/news?page=2',
            (new Location('http', 'example.test', 'news'))->url(queryString: 'page=2'),
        );
    }

    #[Test]
    public function writesANonStandardPortBackIntoTheUrl(): void
    {
        static::assertSame('http://localhost:8094/news', (new Location('http', 'localhost_8094', 'news'))->url());
    }
}
