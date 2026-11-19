<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use DateTimeImmutable;
use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\QueueCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(QueueCheck::class)]
#[CoversClass(Check::class)]
#[Group('unit')]
final class QueueCheckTest extends TestCase
{
    /**
     * @return array<string, array{int, string|null, CheckStatus}>
     */
    public static function provideWaits(): array
    {
        return [
            'nothing waiting'        => [0, null, CheckStatus::Ok],
            'a count without a time' => [2, null, CheckStatus::Ok],
            'just purged'            => [2, '11:58', CheckStatus::Ok],
            'waiting far too long'   => [2, '11:00', CheckStatus::Warning],
        ];
    }

    #[DataProvider('provideWaits')]
    #[Test]
    public function warnsWhenPurgedPagesWaitTooLong(int $waiting, ?string $oldest, CheckStatus $status): void
    {
        $since = null === $oldest ? null : new DateTimeImmutable("2026-11-20 {$oldest}:00");

        static::assertSame(
            $status,
            QueueCheck::of($waiting, $since, new DateTimeImmutable('2026-11-20 12:00:00'), delay: 10)->status,
        );
    }
}
