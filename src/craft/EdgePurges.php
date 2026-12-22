<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Closure;
use Craft;
use craft\helpers\Queue;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\edge\PendingPurgesInterface;
use parallelogram\cache\events\PagesPurgedEvent;
use parallelogram\cache\jobs\EdgePurgeJob;
use parallelogram\cache\Plugin;
use parallelogram\cache\purge\PurgeScope;
use yii\caching\CacheInterface;
use yii\db\Exception;

use function assert;

/**
 * Purges pages from the edge after they were purged from the cache folder,
 * in one job however many saves caused the purges: each purge adds its tags
 * and URLs to the waiting list, and only the first since the last job
 * started queues a new one, a few seconds later.
 *
 * Nothing here can fail the save that caused the purge.
 *
 * @internal
 */
final readonly class EdgePurges
{
    /**
     * Seconds between a purge and the job that sends it, so a burst of saves
     * goes in one request where it can (Cloudflare's Free plan allows five
     * tag purges a minute).
     */
    public const int DELAY = 5;

    public const string FLAG = 'p-cache:edge-purge-queued';

    private const int FLAG_MARGIN = 300;

    /**
     * @param (Closure(EdgePurgeJob, int): void)|null $push Queues the job with a delay in seconds.
     */
    public function __construct(
        private PendingPurgesInterface $pending,
        private CacheInterface $cache,
        private ?Closure $push = null,
    ) {}

    /**
     * Queues purging the pages from the edge, when edge caching is on.
     *
     * @throws \yii\base\Exception When a secrets file can't be read.
     */
    public static function afterPurge(PagesPurgedEvent $event, ?self $purges = null): void
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin || ! $plugin->getSettings()->edgeCaching) {
            return;
        }

        $tags = EdgeServices::tags($plugin->getSettings());
        self::queueSafely(
            $purges ?? EdgeServices::purges(),
            EdgePurge::of(
                PurgeScope::of($event->tags, Services::EVERYTHING_TAGS),
                $tags,
                HostServices::rules($plugin->getSettings())->only($event->urls),
            ),
        );
    }

    /**
     * Queues a purge, logging a waiting list that can't be written.
     */
    public static function queueSafely(self $purges, EdgePurge $purge): void
    {
        try {
            $purges->queue($purge);
        } catch (Exception $exception) {
            Craft::error("Couldn't queue an edge purge: {$exception->getMessage()}", __METHOD__);
        }
    }

    /**
     * Lets the next purge queue a job again, as a job starts.
     */
    public static function release(): void
    {
        $cache = Craft::$app->getCache();
        assert(null !== $cache, description: 'Craft always configures a cache component.');
        $cache->delete(self::FLAG);
    }

    /**
     * @throws Exception When the waiting list can't be written.
     */
    public function queue(EdgePurge $purge): void
    {
        if ($purge->isEmpty()) {
            return;
        }

        $this->pending->add($purge);

        if (! $this->cache->add(self::FLAG, value: true, duration: self::DELAY + self::FLAG_MARGIN)) {
            return;
        }

        $push = $this->push ?? static function (EdgePurgeJob $job, int $delay): void {
            Queue::push($job, delay: $delay);
        };
        $push(new EdgePurgeJob(), self::DELAY);
    }
}
