<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckAction;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\StampCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(StampCheck::class)]
#[CoversClass(Check::class)]
#[UsesClass(CheckAction::class)]
#[Group('unit')]
final class StampCheckTest extends TestCase
{
    /**
     * @return array<string, array{string|null, int, CheckStatus}>
     */
    public static function provideStamps(): array
    {
        return [
            'deployed and current'        => ['2.4.0', 0, CheckStatus::Ok],
            'never deployed'              => [null, 0, CheckStatus::Warning],
            'deployed an earlier build'   => ['2.3.9', 0, CheckStatus::Error],
            'stale files found'           => ['2.4.0', 3, CheckStatus::Error],
            'stale files, never deployed' => [null, 1, CheckStatus::Error],
        ];
    }

    #[DataProvider('provideStamps')]
    #[Test]
    public function flagsPagesFromAnotherBuild(?string $deployed, int $stale, CheckStatus $status): void
    {
        static::assertSame($status, StampCheck::of('2.4.0', $deployed, sampled: 10, stale: $stale)->status);
    }
}
