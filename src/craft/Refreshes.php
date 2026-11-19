<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Closure;
use Craft;
use craft\helpers\Queue;
use parallelogram\cache\events\PagesPurgedEvent;
use parallelogram\cache\jobs\RefreshJob;
use parallelogram\cache\Plugin;
use parallelogram\cache\warm\PendingUrlsInterface;
use yii\caching\CacheInterface;
use yii\db\Exception;

use function assert;

/**
 * Re-warms purged pages after a short delay, in one job however many saves
 * caused the purges: each purge adds its URLs to the waiting list, and only
 * the first purge since the last job started queues a new one.
 *
 * A flag in Craft's cache marks a job as queued. It expires on its own a
 * little after the job should have started, so a job that never ran doesn't
 * stop later refreshes.
 *
 * @internal
 */
final readonly class Refreshes
{
    public const string FLAG = 'p-cache:refresh-queued';

    private const int FLAG_MARGIN = 300;

    /**
     * @param Closure(RefreshJob, int): void|null $push Queues the job with a delay in seconds.
     */
    public function __construct(
        private PendingUrlsInterface $pending,
        private CacheInterface $cache,
        private int $delay,
        private int $batchSize,
        private ?Closure $push = null,
    ) {}

    /**
     * Queues purged pages for warming, when the setting is on. A waiting list
     * that can't be written is logged rather than failing the save that
     * caused the purge.
     */
    public static function afterPurge(PagesPurgedEvent $event, ?self $refreshes = null): void
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin || ! $plugin->getSettings()->refreshPurged) {
            return;
        }

        try {
            ($refreshes ?? WarmServices::refreshes($plugin->getSettings()))->queue($event->urls);
        } catch (Exception $exception) {
            Craft::error("Couldn't queue purged pages for warming: {$exception->getMessage()}", __METHOD__);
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
     * @param list<string> $urls
     *
     * @throws Exception When the waiting list can't be written.
     */
    public function queue(array $urls): void
    {
        if ([] === $urls) {
            return;
        }

        $this->pending->add($urls);

        if (! $this->cache->add(self::FLAG, value: true, duration: $this->delay + self::FLAG_MARGIN)) {
            return;
        }

        $job  = new RefreshJob(['batchSize' => $this->batchSize]);
        $push = $this->push ?? static function (RefreshJob $job, int $delay): void {
            Queue::push($job, delay: $delay);
        };
        $push($job, $this->delay);
    }
}
