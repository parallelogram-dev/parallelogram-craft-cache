<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use craft\helpers\Db;
use Override;
use parallelogram\cache\craft\DbPendingPurges;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(DbPendingPurges::class)]
#[UsesClass(EdgePurge::class)]
#[Group('integration')]
#[Group('craft')]
final class DbPendingPurgesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function forgetsWhatWasPurged(): void
    {
        $pending = new DbPendingPurges();
        $pending->add(new EdgePurge(['pc-a', 'pc-b'], ['https://a/']));
        $pending->done(new EdgePurge(['pc-a'], ['https://a/']));
        $pending->done(new EdgePurge());

        $left = $pending->peek(10);

        static::assertSame([['pc-b'], []], [$left->tags, $left->urls]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsEachTagAndUrlOnceInTheOrderTheyCame(): void
    {
        $pending = new DbPendingPurges();
        $pending->add(new EdgePurge(['pc-b', 'pc-a'], ['https://a/']));
        $pending->add(new EdgePurge(['pc-a', 'pc-c'], ['https://a/']));
        $pending->add(new EdgePurge(['pc-a']));
        $pending->add(new EdgePurge());

        $waiting = $pending->peek(2);

        static::assertSame([['pc-b', 'pc-a'], ['https://a/']], [$waiting->tags, $waiting->urls]);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        Db::delete(DbPendingPurges::TABLE);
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
