<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\models\Site;
use Override;
use parallelogram\cache\craft\ConsoleBaseUrl;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function is_string;
use function putenv;

/**
 * Giving `@web` a value on the command line. Each test starts with `@web`
 * unset, as it is on the command line, and gets the original back after.
 *
 * @internal
 */
#[CoversClass(ConsoleBaseUrl::class)]
#[Group('integration')]
#[Group('craft')]
final class ConsoleBaseUrlTest extends TestCase
{
    private const string VARIABLE = 'P_CACHE_TEST_WEB';

    private string|false $originalWeb = false;

    /**
     * @throws Throwable
     */
    #[Test]
    public function fallsBackToDefaultSiteUrl(): void
    {
        $url = ConsoleBaseUrl::apply(
            setting: '',
            fallback: 'https://fallback.test',
            primary: new Site(['baseUrl' => 'https://primary.test']),
        );

        static::assertSame(['https://fallback.test', 'https://fallback.test'], [$url, Craft::getAlias('@web')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function fallsBackToThePrimarySitesAbsoluteUrl(): void
    {
        $url = ConsoleBaseUrl::apply(
            setting: '',
            fallback: null,
            primary: new Site(['baseUrl' => 'https://primary.test/']),
        );

        static::assertSame(['https://primary.test/', 'https://primary.test'], [$url, Craft::getAlias('@web')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesAnAbsoluteAliasAlone(): void
    {
        Craft::setAlias('@web', path: 'https://already.test');

        $url = ConsoleBaseUrl::apply(
            setting: 'https://setting.test',
            fallback: null,
            primary: null,
        );

        static::assertSame([null, 'https://already.test'], [$url, Craft::getAlias('@web')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesTheAliasUnsetWhenNoCandidateIsAbsolute(): void
    {
        $url = ConsoleBaseUrl::apply(
            setting: '',
            fallback: 'not a url',
            primary: new Site(['baseUrl' => '@web']),
        );

        static::assertSame([null, false], [$url, Craft::getAlias('@web', throwException: false)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesTheAliasUnsetWithoutAnySource(): void
    {
        static::assertNull(ConsoleBaseUrl::apply(
            setting: '',
            fallback: null,
            primary: null,
        ));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesThePluginSettingWithTheSitesPrimarySite(): void
    {
        static::assertSame('https://from-settings.test', ConsoleBaseUrl::fromSettings('https://from-settings.test'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheSettingFirstThroughAnEnvironmentVariable(): void
    {
        putenv(self::VARIABLE . '=https://setting.test/');

        $url = ConsoleBaseUrl::apply(
            setting: '$' . self::VARIABLE,
            fallback: 'https://fallback.test',
            primary: null,
        );

        static::assertSame(['https://setting.test/', 'https://setting.test'], [$url, Craft::getAlias('@web')]);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $web               = Craft::getAlias('@web', throwException: false);
        $this->originalWeb = is_string($web) ? $web : false;
        Craft::setAlias('@web', path: null);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        putenv(self::VARIABLE);
        Craft::setAlias('@web', false === $this->originalWeb ? null : $this->originalWeb);
    }
}
