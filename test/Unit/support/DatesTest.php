<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\support;

use DateTimeImmutable;
use parallelogram\cache\support\Dates;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Dates::class)]
#[Group('unit')]
final class DatesTest extends TestCase
{
    /**
     * @return array<string, array{mixed}>
     */
    public static function provideNonDates(): array
    {
        return [
            'null'           => [null],
            'a number'       => [12],
            'a broken value' => ['yesterday-ish'],
        ];
    }

    #[Test]
    public function readsADatabaseDateAsUtc(): void
    {
        static::assertEquals(new DateTimeImmutable('2026-11-20T01:02:03+00:00'), Dates::fromDb('2026-11-20 01:02:03'));
    }

    #[DataProvider('provideNonDates')]
    #[Test]
    public function readsAnythingElseAsNoDate(mixed $value): void
    {
        static::assertNull(Dates::fromDb($value));
    }
}
