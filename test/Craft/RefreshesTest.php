<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\db\Query;
use craft\db\Table;
use Override;
use parallelogram\cache\craft\DbPendingUrls;
use parallelogram\cache\craft\Refreshes;
use parallelogram\cache\craft\WarmServices;
use parallelogram\cache\events\PagesPurgedEvent;
use parallelogram\cache\jobs\RefreshJob;
use parallelogram\cache\Plugin;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPendingUrls;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\caching\CacheInterface;
use yii\db\Exception;

use function count;

/**
 * @internal
 */
#[CoversClass(Refreshes::class)]
#[CoversClass(WarmServices::class)]
#[Group('integration')]
#[Group('craft')]
final class RefreshesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @var list<array{RefreshJob, int}>
     */
    private array $pushed = [];

    private static function cache(): CacheInterface
    {
        $cache = Craft::$app->getCache();
        static::assertNotNull($cache);

        return $cache;
    }

    private static function queuedRefreshJobs(): int
    {
        return (int) (new Query())->from(Table::QUEUE)
            ->where(['description' => 'Refreshing cached pages'])
            ->count();
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsPurgedPagesToTheWaitingListWhenTheyArePurged(): void
    {
        $this->plugin()->trigger(Plugin::EVENT_AFTER_PURGE, new PagesPurgedEvent(['urls' => ['https://a.test/']]));

        static::assertSame([1, 1], [(new DbPendingUrls())->count(), self::queuedRefreshJobs()]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function doesNothingForAnEmptyPurge(): void
    {
        $pending = new InMemoryPendingUrls();

        $this->refreshes($pending)->queue([]);

        static::assertSame([0, []], [$pending->count(), $this->pushed]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesPurgedPagesAloneWhenRefreshingIsOff(): void
    {
        $this->plugin()->setSettings(['refreshPurged' => false]);
        $pending = new InMemoryPendingUrls();

        Refreshes::afterPurge(new PagesPurgedEvent(['urls' => ['https://a.test/']]), $this->refreshes($pending));

        static::assertSame(0, $pending->count());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function logsAWaitingListThatCantBeWrittenInsteadOfFailing(): void
    {
        Refreshes::afterPurge(
            new PagesPurgedEvent(['urls' => ['https://a.test/']]),
            $this->refreshes(new InMemoryPendingUrls(new Exception('Lost the database'))),
        );

        static::assertSame([], $this->pushed);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function queuesAgainOnceAJobHasStarted(): void
    {
        $refreshes = $this->refreshes(new InMemoryPendingUrls());
        $refreshes->queue(['https://a.test/']);
        Refreshes::release();
        $refreshes->queue(['https://a.test/about']);

        static::assertCount(2, $this->pushed);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function queuesOneDelayedJobForABurstOfPurges(): void
    {
        $pending   = new InMemoryPendingUrls();
        $refreshes = $this->refreshes($pending);

        $refreshes->queue(['https://a.test/', 'https://a.test/about']);
        $refreshes->queue(['https://a.test/news']);

        static::assertSame([3, 1, 10, 25], [
            $pending->count(),
            count($this->pushed),
            $this->pushed[0][1] ?? null,
            ($this->pushed[0][0] ?? null)?->batchSize,
        ]);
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

    private function refreshes(InMemoryPendingUrls $pending): Refreshes
    {
        return new Refreshes($pending, self::cache(), delay: 10, batchSize: 25, push: function (
            RefreshJob $job,
            int $delay,
        ): void {
            $this->pushed[] = [$job, $delay];
        });
    }
}
