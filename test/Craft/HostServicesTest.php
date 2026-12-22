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
    public function readsListedHostsFromEnvironmentVariables(): void
    {
        $this->plugin()->setSettings(['allowedHosts' => ['$PRIMARY_SITE_URL']]);
        $rules = HostServices::rules($this->plugin()->getSettings());

        static::assertSame([true, false], [$rules->allows('localhost'), $rules->allows('example.test')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheHostsOfTheSitesBaseUrlsWhenNoneAreListed(): void
    {
        $this->plugin()->setSettings(['allowedHosts' => []]);
        $rules = HostServices::rules($this->plugin()->getSettings());

        static::assertSame([true, false], [$rules->allows('localhost'), $rules->allows('rt.cindy.cat')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function usesTheListedHostsInsteadOfTheBaseUrls(): void
    {
        $this->plugin()->setSettings(['allowedHosts' => ['https://example.test/']]);
        $rules = HostServices::rules($this->plugin()->getSettings());

        static::assertSame([true, false], [$rules->allows('example.test'), $rules->allows('localhost')]);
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
