<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\support;

use parallelogram\cache\support\Row;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Row::class)]
#[Group('unit')]
final class RowTest extends TestCase
{
    #[Test]
    public function readsIntegersFromNumbersAndNumericText(): void
    {
        $row = ['a' => 3, 'b' => '4', 'c' => 'x'];

        static::assertSame([3, 4, 0, 0], [
            Row::int($row, key: 'a'),
            Row::int($row, key: 'b'),
            Row::int($row, key: 'c'),
            Row::int($row, key: 'd'),
        ]);
    }

    #[Test]
    public function readsStringsOnly(): void
    {
        $row = ['a' => 'x', 'b' => 1];

        static::assertSame(['x', '', ''], [
            Row::string($row, key: 'a'),
            Row::string($row, key: 'b'),
            Row::string($row, key: 'c'),
        ]);
    }
}
