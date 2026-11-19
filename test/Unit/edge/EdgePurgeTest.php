<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\edge;

use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\edge\EdgeTags;
use parallelogram\cache\index\TagKey;
use parallelogram\cache\purge\PurgeScope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function str_repeat;

/**
 * @internal
 */
#[CoversClass(EdgePurge::class)]
#[UsesClass(EdgeTags::class)]
#[UsesClass(PurgeScope::class)]
#[UsesClass(TagKey::class)]
#[Group('unit')]
final class EdgePurgeTest extends TestCase
{
    #[Test]
    public function knowsWhenTheresNothingToPurge(): void
    {
        static::assertSame(
            [true, false, false],
            [(new EdgePurge())->isEmpty(), (new EdgePurge(['a']))->isEmpty(), (new EdgePurge(urls: ['u']))->isEmpty()],
        );
    }

    #[Test]
    public function purgesEverythingByTheInstallTagAlone(): void
    {
        $purge = EdgePurge::of(PurgeScope::of(['p::all']), new EdgeTags('pc'), ['https://a/']);

        static::assertSame([['pc-all'], []], [$purge->tags, $purge->urls]);
    }

    #[Test]
    public function purgesSitesTagsAndThePagesUrls(): void
    {
        $tags  = new EdgeTags('pc');
        $long  = 'element::' . str_repeat('x', times: 300);
        $purge = EdgePurge::of(PurgeScope::of(['p::site:3', 'element::7', $long]), $tags, ['https://a/']);

        static::assertSame(
            [['pc-site-3', $tags->of('element::7'), $tags->of(TagKey::of($long))], ['https://a/']],
            [$purge->tags, $purge->urls],
        );
    }
}
