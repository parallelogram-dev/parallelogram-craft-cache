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
            'http://example.test_8080/news?page=2',
            (new Location('http', 'example.test_8080', 'news'))->url(queryString: 'page=2'),
        );
    }
}
