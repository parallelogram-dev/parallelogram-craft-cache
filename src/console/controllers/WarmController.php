<?php

declare(strict_types=1);

namespace parallelogram\cache\console\controllers;

use Craft;
use craft\console\Controller;
use craft\helpers\Queue;
use Override;
use parallelogram\cache\craft\WarmServices;
use parallelogram\cache\craft\WarmUrls;
use parallelogram\cache\jobs\WarmJob;
use parallelogram\cache\Plugin;
use parallelogram\cache\warm\WarmOutcome;
use parallelogram\cache\warm\WarmStatus;
use yii\console\ExitCode;

/**
 * Warms the cache: renders every URL the sitemap lists (or every live entry
 * and category without a sitemap provider), so visitors get cached pages.
 *
 * @internal
 */
final class WarmController extends Controller
{
    /**
     * The most URLs to warm; 0 for all of them.
     */
    public int $limit = 0;

    /**
     * Queue the warm instead of running it here.
     */
    public bool $queue = false;

    /**
     * A site handle, to warm only that site.
     */
    public string $site = '';

    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin) {
            $this->stderr("Parallelogram Cache isn't installed.\n");

            return ExitCode::UNAVAILABLE;
        }

        $siteId = null;

        if ('' !== $this->site) {
            $site = Craft::$app->getSites()->getSiteByHandle($this->site);

            if (null === $site) {
                $this->stderr("There's no site with the handle “{$this->site}”.\n");

                return ExitCode::USAGE;
            }

            $siteId = (int) $site->id;
        }

        $settings = $plugin->getSettings();

        if ($this->queue) {
            Queue::push(new WarmJob([
                'siteId'    => $siteId,
                'limit'     => $this->limit,
                'batchSize' => $settings->warmBatchSize,
            ]));
            $this->stdout("Queued warming the cache.\n");

            return ExitCode::OK;
        }

        $tally = WarmServices::warmer($settings)->warm(
            WarmUrls::collect($siteId, $this->limit),
            function (WarmOutcome $outcome): void {
                $this->stdout(
                    WarmStatus::Cached === $outcome->status
                        ? "✓ {$outcome->url}\n"
                        : "✗ {$outcome->url}: {$outcome->detail}\n",
                );
            },
        );
        $this->stdout("{$tally->summary()}\n");

        return 0 === $tally->count(WarmStatus::Failed) ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function options($actionID): array
    {
        return [...parent::options($actionID), 'site', 'limit', 'queue'];
    }
}
