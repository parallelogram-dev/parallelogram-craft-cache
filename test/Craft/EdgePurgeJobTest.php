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
use parallelogram\cache\edge\CloudflareApi;
use parallelogram\cache\edge\EdgeApiException;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\edge\EdgePurger;
use parallelogram\cache\edge\EdgeTags;
use parallelogram\cache\jobs\EdgePurgeJob;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPendingPurges;
use parallelogram\cache\test\TestAsset\Fake\RecordingEdgeApi;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

use function count;

/**
 * No test reaches Cloudflare: with edge caching on, the job's credentials
 * are left empty, so the API refuses before sending anything.
 *
 * @internal
 */
#[CoversClass(EdgePurgeJob::class)]
#[CoversClass(EdgeServices::class)]
#[UsesClass(CloudflareApi::class)]
#[UsesClass(EdgePurge::class)]
#[UsesClass(EdgePurger::class)]
#[UsesClass(EdgeTags::class)]
#[Group('integration')]
#[Group('craft')]
final class EdgePurgeJobTest extends TestCase
{
    use UsesCraftAppTrait;

    private static function queuedJobs(): int
    {
        return (int) (new Query())->from(Table::QUEUE)
            ->where(['description' => 'Purging pages from Cloudflare'])
            ->count();
    }

    #[Test]
    public function describesItselfAndTriesARefusedPurgeAgainAFewTimes(): void
    {
        $job     = new EdgePurgeJob();
        $refused = new EdgeApiException('Rate limited');

        static::assertSame(
            ['Purging pages from Cloudflare', 120, true, false, false],
            [
                $job->getDescription(),
                $job->getTtr(),
                $job->canRetry(4, $refused),
                $job->canRetry(5, $refused),
                $job->canRetry(1, new RuntimeException('Bug')),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function doesNothingWhileEdgeCachingIsOff(): void
    {
        (new DbPendingPurges())->add(new EdgePurge(['pc-a']));
        Craft::$app->getCache()?->set(EdgePurges::FLAG, value: true);

        (new EdgePurgeJob())->execute(Craft::$app->getQueue());

        static::assertSame(
            [['pc-a'], false],
            [(new DbPendingPurges())->peek(10)->tags, Craft::$app->getCache()?->exists(EdgePurges::FLAG)],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function failsSoTheQueueTriesAgainWhenCloudflareRefuses(): void
    {
        $this->plugin()->setSettings(['edgeCaching' => true]);
        (new DbPendingPurges())->add(new EdgePurge(['pc-a']));

        $this->expectExceptionObject(new EdgeApiException("Cloudflare's zone ID or API token isn't set."));

        (new EdgePurgeJob())->execute(Craft::$app->getQueue());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function queuesAnotherJobWhileMoreAreWaiting(): void
    {
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(['pc-a', 'pc-b']));
        $pushed = [];
        $push   = static function (EdgePurgeJob $job) use (&$pushed): void {
            $pushed[] = $job;
        };

        EdgePurgeJob::send(new EdgePurger($pending, new RecordingEdgeApi(), batch: 1), $pending, $push);
        $afterFirst = count($pushed);
        EdgePurgeJob::send(new EdgePurger($pending, new RecordingEdgeApi(), batch: 1), $pending, $push);
        EdgePurgeJob::send(new EdgePurger($pending, new RecordingEdgeApi(), batch: 1), $pending, $push);

        static::assertSame([1, 1], [$afterFirst, count($pushed)]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function queuesTheNextJobInCraftsQueueByDefault(): void
    {
        $pending = new InMemoryPendingPurges();
        $pending->add(new EdgePurge(['pc-a', 'pc-b']));
        $before = self::queuedJobs();

        EdgePurgeJob::send(new EdgePurger($pending, new RecordingEdgeApi(), batch: 1), $pending);

        static::assertSame($before + 1, self::queuedJobs());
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
