<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\UntaggedCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(UntaggedCheck::class)]
#[CoversClass(Check::class)]
#[Group('unit')]
final class UntaggedCheckTest extends TestCase
{
    #[Test]
    public function listsPagesThatRecordedNoElements(): void
    {
        $check = UntaggedCheck::of(1, ['https://a/feed']);

        static::assertSame([CheckStatus::Warning, ['https://a/feed']], [$check->status, $check->details]);
    }

    #[Test]
    public function passesWhenEveryPageRecordedElements(): void
    {
        static::assertSame(CheckStatus::Ok, UntaggedCheck::of(0, [])->status);
    }
}
