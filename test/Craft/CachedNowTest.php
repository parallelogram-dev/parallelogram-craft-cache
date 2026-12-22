<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use Override;
use parallelogram\cache\craft\CachedNow;
use parallelogram\cache\craft\Services;
use parallelogram\cache\store\Stamp;
use parallelogram\cache\test\Trait\StubsRequestsTrait;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(CachedNow::class)]
#[Group('integration')]
#[Group('craft')]
final class CachedNowTest extends TestCase
{
    use StubsRequestsTrait;
    use UsesCraftAppTrait;

    private const string FILE = 'https/example.test/news/index.html';

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsACurrentFile(): void
    {
        $this->write(Services::stamp($this->plugin()->getSettings()));

        static::assertTrue($this->check());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function ignoresAFileFromAnotherBuild(): void
    {
        $this->write(new Stamp('an-older-build'));

        static::assertFalse($this->check());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function seesNothingForAPageThatIsntCached(): void
    {
        $this->plugin()->setSettings(['excludedUris' => [['siteUid' => '', 'pattern' => '^news']]]);

        static::assertFalse($this->check());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function seesNothingWhileCachingIsOff(): void
    {
        $this->write(Services::stamp($this->plugin()->getSettings()));
        $this->plugin()->setSettings(['enabled' => false]);

        static::assertFalse($this->check());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function seesNothingWithoutAFile(): void
    {
        static::assertFalse($this->check());
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setPrimaryBaseUrl('https://example.test/');
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }

    /**
     * @throws Throwable
     */
    private function check(): bool
    {
        return CachedNow::check(
            self::stubRequest(),
            Craft::$app->getSites()->getPrimarySite(),
            $this->plugin()->getSettings(),
        );
    }

    /**
     * @throws Throwable
     */
    private function write(Stamp $stamp): void
    {
        Services::files($this->plugin()->getSettings())->write(self::FILE, "<html></html>{$stamp->mark()}");
    }
}
