<?php

declare(strict_types=1);

namespace parallelogram\cache\jobs;

use Closure;
use Craft;
use craft\helpers\Queue;
use craft\queue\BaseJob;
use Override;
use parallelogram\cache\craft\EdgePurges;
use parallelogram\cache\craft\EdgeServices;
use parallelogram\cache\edge\EdgeApiException;
use parallelogram\cache\edge\EdgePurger;
use parallelogram\cache\edge\PendingPurgesInterface;
use parallelogram\cache\Plugin;
use yii\queue\RetryableJobInterface;

/**
 * Sends the tags and URLs waiting to be purged from the edge, a batch of
 * each, and queues another job while more are waiting. A refused purge
 * fails the job, which the queue tries again; what wasn't purged stays
 * waiting. A URL the edge keeps refusing while the credentials work is
 * dropped, and logged, instead.
 *
 * @api
 */
final class EdgePurgeJob extends BaseJob implements RetryableJobInterface
{
    private const int ATTEMPTS = 5;

    /**
     * Sends a batch, and queues another job while more are waiting.
     *
     * @param (Closure(self): void)|null $push Queues the next job.
     *
     * @throws EdgeApiException When Cloudflare refuses a purge.
     */
    public static function send(EdgePurger $purger, PendingPurgesInterface $pending, ?Closure $push = null): void
    {
        if (! $purger->run() || $pending->peek(1)->isEmpty()) {
            return;
        }

        $push ??= static function (self $job): void {
            Queue::push($job);
        };
        $push(new self());
    }

    /**
     * @param int        $attempt
     * @param \Throwable $error
     */
    #[Override]
    public function canRetry($attempt, $error): bool
    {
        return $attempt < self::ATTEMPTS && $error instanceof EdgeApiException;
    }

    /**
     * @throws EdgeApiException When Cloudflare refuses a purge.
     */
    #[Override]
    public function execute($queue): void
    {
        EdgePurges::release();
        $plugin = Plugin::getInstance();

        if (null === $plugin || ! $plugin->getSettings()->edgeCaching) {
            return;
        }

        self::send(EdgeServices::purger($plugin->getSettings()), EdgeServices::pending());
    }

    #[Override]
    public function getTtr(): int
    {
        return 120;
    }

    #[Override]
    protected function defaultDescription(): ?string
    {
        return Craft::t('p-cache', message: 'Purging pages from Cloudflare');
    }
}
