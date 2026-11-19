<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\PagesCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(PagesCheck::class)]
#[CoversClass(Check::class)]
#[Group('unit')]
final class PagesCheckTest extends TestCase
{
    #[Test]
    public function countsPagesPerSite(): void
    {
        static::assertEquals(
            new Check('Cached pages', CheckStatus::Ok, '5 page(s) are cached.', ['English: 3', 'French: 2']),
            PagesCheck::of(['English' => 3, 'French' => 2], aged: 0, maxAge: 7),
        );
    }

    #[Test]
    public function saysWhenNothingIsCached(): void
    {
        static::assertSame(CheckStatus::Info, PagesCheck::of([], aged: 0, maxAge: 7)->status);
    }

    #[Test]
    public function warnsAboutPagesOlderThanTheMaxAge(): void
    {
        static::assertSame(CheckStatus::Warning, PagesCheck::of(['English' => 3], aged: 1, maxAge: 7)->status);
    }
}
