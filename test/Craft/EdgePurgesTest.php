<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\db\Query;
use craft\db\Table;
use craft\helpers\Db;
use Override;
use parallelogram\cache\craft\DbPendingPurges;
use parallelogram\cache\craft\EdgePurges;
use parallelogram\cache\craft\EdgeServices;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\edge\EdgeTags;
use parallelogram\cache\events\PagesPurgedEvent;
use parallelogram\cache\jobs\EdgePurgeJob;
use parallelogram\cache\Plugin;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPendingPurges;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\caching\CacheInterface;
use yii\db\Exception;

use function count;

/**
 * @internal
 */
#[CoversClass(EdgePurges::class)]
#[CoversClass(EdgeServices::class)]
#[UsesClass(EdgePurge::class)]
#[UsesClass(EdgeTags::class)]
#[Group('integration')]
#[Group('craft')]
final class EdgePurgesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @var list<array{EdgePurgeJob, int}>
     */
    private array $pushed = [];

    private static function cache(): CacheInterface
    {
        $cache = Craft::$app->getCache();
        static::assertNotNull($cache);

        return $cache;
    }

    private static function queuedJobs(): int
    {
        return (int) (new Query())->from(Table::QUEUE)
            ->where(['description' => 'Purging pages from Cloudflare'])
            ->count();
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function doesNothingForAnEmptyPurge(): void
    {
        $pending = new InMemoryPendingPurges();

        $this->purges($pending)->queue(new EdgePurge());

        static::assertSame([true, []], [$pending->peek(10)->isEmpty(), $this->pushed]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesOutUrlsOfHostsTheSiteDoesNotOwn(): void
    {
        $this->plugin()->setSettings(['edgeCaching' => true]);
        $this->setPrimaryBaseUrl('https://example.test/');

        $this->plugin()->trigger(Plugin::EVENT_AFTER_PURGE, new PagesPurgedEvent([
            'urls' => ['https://example.test/news', 'https://rt.cindy.cat/swimmers', 'https://example.test./'],
            'tags' => ['element::1'],
        ]));

        static::assertSame(['https://example.test/news'], (new DbPendingPurges())->peek(10)->urls);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesTheEdgeAloneWhileEdgeCachingIsOff(): void
    {
        $pending = new InMemoryPendingPurges();

        EdgePurges::afterPurge(new PagesPurgedEvent(['urls' => ['https://a/']]), $this->purges($pending));

        static::assertTrue($pending->peek(10)->isEmpty());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function logsAWaitingListThatCantBeWrittenInsteadOfFailing(): void
    {
        $this->plugin()->setSettings(['edgeCaching' => true]);

        EdgePurges::afterPurge(
            new PagesPurgedEvent(['urls' => ['https://a/'], 'tags' => ['element::1']]),
            $this->purges(new InMemoryPendingPurges(new Exception('Lost the database'))),
        );

        static::assertSame([], $this->pushed);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesThePagesTagsAndUrlsFromTheEdge(): void
    {
        $this->plugin()->setSettings(['edgeCaching' => true, 'edgeTagPrefix' => 'if']);

        $this->plugin()->trigger(Plugin::EVENT_AFTER_PURGE, new PagesPurgedEvent([
            'urls' => ['https://example.test/news'],
            'tags' => ['element::1'],
        ]));
        $waiting = (new DbPendingPurges())->peek(10);

        static::assertSame(
            [[(new EdgeTags('if'))->of('element::1')], ['https://example.test/news'], 1],
            [$waiting->tags, $waiting->urls, self::queuedJobs()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function queuesAgainOnceAJobHasStarted(): void
    {
        $purges = $this->purges(new InMemoryPendingPurges());
        $purges->queue(new EdgePurge(['pc-a']));
        EdgePurges::release();
        $purges->queue(new EdgePurge(['pc-b']));

        static::assertCount(2, $this->pushed);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function queuesOneDelayedJobForABurstOfPurges(): void
    {
        $pending = new InMemoryPendingPurges();
        $purges  = $this->purges($pending);

        $purges->queue(new EdgePurge(['pc-a']));
        $purges->queue(new EdgePurge(['pc-b'], ['https://a/']));

        static::assertSame(
            [['pc-a', 'pc-b'], 1, EdgePurges::DELAY],
            [$pending->peek(10)->tags, count($this->pushed), $this->pushed[0][1] ?? null],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setPrimaryBaseUrl('https://example.test/');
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

    private function purges(InMemoryPendingPurges $pending): EdgePurges
    {
        return new EdgePurges($pending, self::cache(), push: function (EdgePurgeJob $job, int $delay): void {
            $this->pushed[] = [$job, $delay];
        });
    }
}
