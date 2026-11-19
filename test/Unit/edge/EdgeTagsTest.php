<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\edge;

use parallelogram\cache\edge\EdgeTags;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function count;
use function explode;
use function range;
use function strlen;

/**
 * @internal
 */
#[CoversClass(EdgeTags::class)]
#[Group('unit')]
final class EdgeTagsTest extends TestCase
{
    #[Test]
    public function keepsTheHeaderWithinCloudflaresLimit(): void
    {
        $tags = [];

        foreach (range(1, end: 2000) as $id) {
            $tags[] = "element::craft\\elements\\Entry::{$id}";
        }

        $header = (new EdgeTags('pc'))->header(1, $tags);
        $parts  = explode(',', $header);

        static::assertSame(
            [true, 'pc-all', 'pc-site-1', true],
            [strlen($header) <= EdgeTags::HEADER_LIMIT, $parts[0], $parts[1] ?? '', count($parts) < 2002],
        );
    }

    #[Test]
    public function mapsATagTheSameWayWhateverItsCase(): void
    {
        $tags = new EdgeTags('pc');

        static::assertSame(
            [$tags->of('element::12'), 19],
            [$tags->of('ELEMENT::12'), strlen($tags->of('element::12'))],
        );
    }

    #[Test]
    public function startsWithTheInstallAndSiteTagsAndListsEachTagOnce(): void
    {
        $tags = new EdgeTags('if');

        static::assertSame(
            "if-all,if-site-2,{$tags->of('element::1')}",
            $tags->header(2, ['element::1', 'Element::1']),
        );
    }
}
