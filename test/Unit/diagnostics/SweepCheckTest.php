<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use DateTimeImmutable;
use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckAction;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\SweepCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SweepCheck::class)]
#[CoversClass(Check::class)]
#[UsesClass(CheckAction::class)]
#[Group('unit')]
final class SweepCheckTest extends TestCase
{
    /**
     * @return array<string, array{string|null, CheckStatus}>
     */
    public static function provideRuns(): array
    {
        return [
            'never ran'    => [null, CheckStatus::Warning],
            'ran recently' => ['11:55', CheckStatus::Ok],
            'stopped'      => ['10:00', CheckStatus::Warning],
        ];
    }

    #[DataProvider('provideRuns')]
    #[Test]
    public function warnsWhenCronStoppedRunningIt(?string $lastRun, CheckStatus $status): void
    {
        $run = null === $lastRun ? null : new DateTimeImmutable("2026-11-20 {$lastRun}:00");

        static::assertSame($status, SweepCheck::of($run, new DateTimeImmutable('2026-11-20 12:00:00'))->status);
    }
}
