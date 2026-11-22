<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use DateTimeImmutable;
use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckAction;
use parallelogram\cache\diagnostics\StampCheck;
use parallelogram\cache\diagnostics\SweepCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(CheckAction::class)]
#[UsesClass(Check::class)]
#[UsesClass(StampCheck::class)]
#[UsesClass(SweepCheck::class)]
#[Group('unit')]
final class CheckActionTest extends TestCase
{
    #[Test]
    public function offersNothingWhenAllIsWell(): void
    {
        static::assertNull(StampCheck::of(
            current: '2',
            deployed: '2',
            sampled: 10,
            stale: 0,
        )->action);
    }

    #[Test]
    public function offersTheDeployPurgeWhenPagesBelongToAnotherBuild(): void
    {
        static::assertEquals(
            new CheckAction('Purge for this build now', 'p-cache/utility/deploy', 'php craft p-cache/deploy'),
            StampCheck::of(
                current: '2',
                deployed: '1',
                sampled: 10,
                stale: 3,
            )->action,
        );
    }

    #[Test]
    public function offersTheSweepWhenItHasStopped(): void
    {
        static::assertEquals(
            new CheckAction('Run the sweep now', 'p-cache/utility/sweep', 'php craft p-cache/sweep'),
            SweepCheck::of(null, new DateTimeImmutable())->action,
        );
    }
}
