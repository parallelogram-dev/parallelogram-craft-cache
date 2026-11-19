<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\dynamic;

use InvalidArgumentException;
use parallelogram\cache\dynamic\Fragment;
use parallelogram\cache\dynamic\FragmentName;
use parallelogram\cache\dynamic\FragmentRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(FragmentRegistry::class)]
#[UsesClass(Fragment::class)]
#[UsesClass(FragmentName::class)]
#[Group('unit')]
final class FragmentRegistryTest extends TestCase
{
    #[Test]
    public function findsRegisteredFragmentsByName(): void
    {
        $count    = Fragment::value(static fn(): int => 3);
        $registry = FragmentRegistry::of(['enquiryCount' => $count]);

        static::assertSame([$count, null], [$registry->get('enquiryCount'), $registry->get('cart')]);
    }

    #[Test]
    public function rejectsABadlyNamedFragment(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FragmentRegistry::of(['csrf' => Fragment::value(static fn(): int => 1)]);
    }
}
