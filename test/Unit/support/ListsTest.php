<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\support;

use parallelogram\cache\support\Lists;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(Lists::class)]
#[Group('unit')]
final class ListsTest extends TestCase
{
    #[Test]
    public function findsWhetherAnyItemPassesWithItsKey(): void
    {
        $isB = static fn(int $value, string $key): bool => 'b' === $key && $value > 1;

        static::assertSame([true, false], [Lists::any(['a' => 1, 'b' => 2], $isB), Lists::any(['a' => 1], $isB)]);
    }
}
