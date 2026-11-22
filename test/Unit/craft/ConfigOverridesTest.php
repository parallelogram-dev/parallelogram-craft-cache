<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\craft;

use parallelogram\cache\craft\ConfigOverrides;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(ConfigOverrides::class)]
#[Group('unit')]
final class ConfigOverridesTest extends TestCase
{
    /**
     * @return array<string, array{mixed, list<string>}>
     */
    public static function provideConfigs(): array
    {
        return [
            'settings it sets'     => [['enabled' => true, 'maxAge' => 3], ['enabled', 'maxAge']],
            'not settings'         => [['nonsense' => 1, 0 => 'listed'], []],
            'no file'              => [[], []],
            'something not a list' => ['text', []],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideConfigs')]
    #[Test]
    public function namesTheSettingsTheFileSets(mixed $config, array $expected): void
    {
        static::assertSame($expected, ConfigOverrides::of($config));
    }
}
