<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\services\ProjectConfig;
use Override;
use parallelogram\cache\craft\Stamps;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function putenv;

/**
 * @internal
 */
#[CoversClass(Stamps::class)]
#[Group('integration')]
#[Group('craft')]
final class StampsTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string VARIABLE = 'P_CACHE_TEST_BUILD';

    /**
     * @throws Throwable
     */
    #[Test]
    public function fallsBackToWhenProjectConfigLastChanged(): void
    {
        $changed = (string) Craft::$app->getProjectConfig()->get('dateModified');

        static::assertSame(
            ["config-{$changed}", "config-{$changed}"],
            [
                Stamps::current(self::VARIABLE, Craft::$app->getProjectConfig())->value,
                Stamps::current('', Craft::$app->getProjectConfig())->value,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function saysNoneWithoutEither(): void
    {
        $config = static::createStub(ProjectConfig::class);
        $config->method('get')->willReturn(null);

        static::assertSame('none', Stamps::current('', $config)->value);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheBuildVariableWhenItHasAValue(): void
    {
        putenv(self::VARIABLE . '= 2.4.0 ');

        static::assertSame('2.4.0', Stamps::current(self::VARIABLE, Craft::$app->getProjectConfig())->value);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        putenv(self::VARIABLE);
        $this->tearDownCraft();
    }
}
