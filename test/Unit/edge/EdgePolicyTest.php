<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\edge;

use parallelogram\cache\edge\EdgePolicy;
use parallelogram\cache\edge\EdgeTags;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(EdgePolicy::class)]
#[CoversClass(EdgeTags::class)]
#[Group('unit')]
final class EdgePolicyTest extends TestCase
{
    #[Test]
    public function keepsEverythingElsePrivate(): void
    {
        static::assertSame(
            ['Cache-Control' => 'private, no-store'],
            (new EdgePolicy(new EdgeTags('pc'), sharedMaxAge: 300))->private(),
        );
    }

    #[Test]
    public function letsCloudflareKeepACachedPageButNotBrowsers(): void
    {
        static::assertSame(
            ['Cache-Control' => 'public, max-age=0, s-maxage=120', 'Cache-Tag' => 'pc-all,pc-site-1'],
            (new EdgePolicy(new EdgeTags('pc'), sharedMaxAge: 120))->cacheable(1, []),
        );
    }
}
