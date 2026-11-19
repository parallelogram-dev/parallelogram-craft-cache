<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Override;
use parallelogram\cache\craft\DbPendingUrls;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(DbPendingUrls::class)]
#[Group('integration')]
#[Group('craft')]
final class DbPendingUrlsTest extends TestCase
{
    use UsesCraftAppTrait;

    private DbPendingUrls $pending;

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsEachUrlOnce(): void
    {
        $this->pending->add(['https://a.test/', 'https://a.test/about', 'https://a.test/']);
        $this->pending->add(['https://a.test/about', 'https://a.test/news']);

        static::assertSame(3, $this->pending->count());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsNothingFromAnEmptyList(): void
    {
        $this->pending->add([]);

        static::assertSame(0, $this->pending->count());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsNothingWhenEveryUrlIsAlreadyWaiting(): void
    {
        $this->pending->add(['https://a.test/', 'https://a.test/about']);
        $this->pending->add(['https://a.test/about']);

        static::assertSame(2, $this->pending->count());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function handsOverNothingWhenNothingIsWaiting(): void
    {
        static::assertSame([], $this->pending->take(10));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function handsOverTheOldestUrlsAndKeepsTheRest(): void
    {
        $this->pending->add(['https://a.test/c']);
        $this->pending->add(['https://a.test/a', 'https://a.test/b']);

        static::assertSame([['https://a.test/c', 'https://a.test/a'], 1], [
            $this->pending->take(2),
            $this->pending->count(),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->pending = new DbPendingUrls();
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
