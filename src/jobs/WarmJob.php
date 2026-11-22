<?php

declare(strict_types=1);

namespace parallelogram\cache\jobs;

use Craft;
use craft\base\Batchable;
use craft\queue\BaseBatchedJob;
use DateTimeImmutable;
use Override;
use parallelogram\cache\craft\DbSweepState;
use parallelogram\cache\craft\UrlBatch;
use parallelogram\cache\craft\WarmServices;
use parallelogram\cache\craft\WarmUrls;
use parallelogram\cache\Plugin;
use parallelogram\cache\warm\WarmStatus;
use yii\db\Exception;

use function is_string;

/**
 * Warms every URL of one site, or every site: those registered providers
 * list (such as Parallelogram SEO's sitemap), otherwise each site's live
 * entries and categories. Pages that already have a current file are left
 * as they are.
 *
 * @api
 */
final class WarmJob extends BaseBatchedJob
{
    /**
     * The name the time of the last finished warm is kept under.
     */
    public const string LAST_RUN = 'warm';

    /**
     * The most URLs to warm; 0 for all of them.
     */
    public int $limit = 0;

    public ?int $siteId = null;

    /**
     * @var list<string>|null The URLs this job warms, collected when it starts.
     */
    public ?array $urls = null;

    /**
     * Warms one URL, logging anything that wasn't cached.
     */
    public static function warmOne(mixed $url): void
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin || ! is_string($url)) {
            return;
        }

        $outcome = WarmServices::warmer($plugin->getSettings())->one($url);

        if (WarmStatus::Failed === $outcome->status) {
            Craft::warning("Couldn't warm {$url}: {$outcome->detail}", __METHOD__);
        }
    }

    /**
     * Records when warming last finished, for the Cache utility.
     *
     * @throws Exception When the time can't be saved.
     */
    #[Override]
    protected function after(): void
    {
        (new DbSweepState())->set(self::LAST_RUN, new DateTimeImmutable());
    }

    #[Override]
    protected function defaultDescription(): ?string
    {
        return Craft::t('p-cache', message: 'Warming cached pages');
    }

    #[Override]
    protected function loadData(): Batchable
    {
        $this->urls ??= WarmUrls::collect($this->siteId, $this->limit);

        return new UrlBatch($this->urls);
    }

    #[Override]
    protected function processItem(mixed $item): void
    {
        self::warmOne($item);
    }
}
