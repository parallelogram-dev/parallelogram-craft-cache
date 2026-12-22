<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Override;
use parallelogram\cache\craft\HostServices;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(HostServices::class)]
#[Group('integration')]
#[Group('craft')]
final class HostServicesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function holdsAnAtWebSiteToDefaultSiteUrlWithoutPrimarySiteUrl(): void
    {
        $this->useRequestHost();
        $this->setEnv('DEFAULT_SITE_URL', 'https://other.test/');
        $rules = HostServices::rules($this->plugin()->getSettings());

        static::assertSame([true, false], [$rules->allows('other.test'), $rules->allows('example.test')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function holdsAnAtWebSiteToPrimarySiteUrl(): void
    {
        $this->useRequestHost();
        $this->setEnv('PRIMARY_SITE_URL', 'https://example.test/');
        $this->setEnv('DEFAULT_SITE_URL', 'https://other.test/');
        $rules = HostServices::rules($this->plugin()->getSettings());

        static::assertSame([true, false], [$rules->allows('example.test'), $rules->allows('other.test')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function holdsAnAtWebSiteToWarmBaseUrlWithoutEitherVariable(): void
    {
        $this->useRequestHost();
        $this->plugin()->setSettings(['warmBaseUrl' => 'https://warm.test/']);
        $rules = HostServices::rules($this->plugin()->getSettings());

        static::assertSame([true, false], [$rules->allows('warm.test'), $rules->allows('example.test')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesNoHostForAnAtWebSiteWithNoAbsoluteUrl(): void
    {
        $this->useRequestHost();
        $this->setEnv('PRIMARY_SITE_URL', '/relative');
        $rules = HostServices::rules($this->plugin()->getSettings());

        static::assertSame([false, true], [$rules->isRestricted(), $rules->allows('rt.cindy.cat')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheHostOfAnEnvironmentBaseUrl(): void
    {
        $this->setEnv('PRIMARY_SITE_URL', 'https://example.test/');
        $this->setPrimaryBaseUrl('$PRIMARY_SITE_URL');
        $rules = HostServices::rules($this->plugin()->getSettings());

        static::assertSame([true, false], [$rules->allows('example.test'), $rules->allows('rt.cindy.cat')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheHostsOfTheSitesBaseUrls(): void
    {
        $this->setPrimaryBaseUrl('https://example.test/');
        $rules = HostServices::rules($this->plugin()->getSettings());

        static::assertSame([true, false], [$rules->allows('example.test'), $rules->allows('rt.cindy.cat')]);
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
        $this->tearDownCraft();
    }
}
