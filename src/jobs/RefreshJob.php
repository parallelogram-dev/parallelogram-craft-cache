<?php

declare(strict_types=1);

namespace parallelogram\cache\jobs;

use Craft;
use craft\helpers\Queue;
use craft\queue\BaseJob;
use Override;
use parallelogram\cache\craft\Refreshes;
use parallelogram\cache\craft\WarmServices;
use yii\db\Exception;

use function count;

/**
 * Warms pages that were purged, a batch at a time: it takes the oldest
 * waiting URLs when it runs (not when it's queued, so purges during the
 * delay join it), and queues another job while URLs are still waiting.
 *
 * @api
 */
final class RefreshJob extends BaseJob
{
    /**
     * How many waiting URLs this job warms.
     */
    public int $batchSize = 25;

    /**
     * @throws Exception When the waiting list can't be read.
     */
    #[Override]
    public function execute($queue): void
    {
        Refreshes::release();
        $pending = WarmServices::pending();
        $urls    = $pending->take($this->batchSize);

        foreach ($urls as $index => $url) {
            $this->setProgress($queue, ($index + 1) / count($urls), $url);
            WarmJob::warmOne($url);
        }

        if ($pending->count() > 0) {
            Queue::push(new self(['batchSize' => $this->batchSize]));
        }
    }

    #[Override]
    protected function defaultDescription(): ?string
    {
        return Craft::t('p-cache', message: 'Refreshing cached pages');
    }
}
