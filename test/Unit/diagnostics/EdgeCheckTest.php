<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\EdgeCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(EdgeCheck::class)]
#[CoversClass(Check::class)]
#[Group('unit')]
final class EdgeCheckTest extends TestCase
{
    #[Test]
    public function reportsWhetherTheCredentialsReachTheZone(): void
    {
        static::assertSame(
            [CheckStatus::Ok, CheckStatus::Error, CheckStatus::Info],
            [EdgeCheck::of(null)->status, EdgeCheck::of('Invalid token')->status, EdgeCheck::off()->status],
        );
    }

    #[Test]
    public function saysWhyPurgesCantReachTheEdge(): void
    {
        static::assertStringEndsWith(': Invalid token', EdgeCheck::of('Invalid token')->message);
    }
}
