<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\sweep;

use DateTimeImmutable;
use parallelogram\cache\sweep\SweepWindow;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(SweepWindow::class)]
#[Group('unit')]
final class SweepWindowTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string|null, string|null}>
     */
    public static function provideWindows(): array
    {
        return [
            'since the last sweep'                => ['10:00', '08:00', '10:00'],
            'first sweep, since the oldest page'  => [null, '08:00', '08:00'],
            'first sweep with nothing cached'     => [null, null, null],
            'the last sweep was this very moment' => ['12:00', '08:00', null],
            'a clock that went backwards'         => ['13:00', null, null],
        ];
    }

    #[DataProvider('provideWindows')]
    #[Test]
    public function startsAtTheLastSweepOrElseTheOldestPage(?string $lastRun, ?string $oldest, ?string $start): void
    {
        $at = static fn(?string $time): ?DateTimeImmutable => null === $time
            ? null
            : new DateTimeImmutable("2026-11-20 {$time}:00");

        static::assertEquals(
            $at($start),
            SweepWindow::between($at($lastRun), $at($oldest), new DateTimeImmutable('2026-11-20 12:00:00'))->start(),
        );
    }
}
