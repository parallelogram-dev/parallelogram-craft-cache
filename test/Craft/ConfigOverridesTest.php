<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use parallelogram\cache\craft\ConfigOverrides;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The sandbox has no config/p-cache.php, so nothing is overridden there.
 *
 * @internal
 */
#[CoversClass(ConfigOverrides::class)]
#[Group('integration')]
#[Group('craft')]
final class ConfigOverridesTest extends TestCase
{
    #[Test]
    public function readsTheSitesConfigFile(): void
    {
        static::assertSame([], ConfigOverrides::names());
    }
}
