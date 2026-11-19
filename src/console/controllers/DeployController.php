<?php

declare(strict_types=1);

namespace parallelogram\cache\console\controllers;

use craft\console\Controller;
use craft\helpers\Queue;
use Override;
use parallelogram\cache\craft\EdgePurges;
use parallelogram\cache\craft\EdgeServices;
use parallelogram\cache\craft\Services;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\jobs\WarmJob;
use parallelogram\cache\Plugin;
use parallelogram\cache\store\StorageException;
use Random\RandomException;
use yii\base\Exception;
use yii\console\ExitCode;

/**
 * Purges every cached page when the build stamp has changed since the last
 * deploy (from Cloudflare too, while edge caching is on), then queues
 * warming them again. Run it as a deploy step.
 *
 * @internal
 */
final class DeployController extends Controller
{
    /**
     * Purge everything even when the stamp hasn't changed.
     */
    public bool $force = false;

    /**
     * Don't queue warming the cache after purging it.
     */
    public bool $noWarm = false;

    /**
     * @throws StorageException When the cache folder can't be cleared.
     * @throws RandomException When the build marker can't be written.
     * @throws Exception When project config can't be read for the build stamp.
     */
    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin) {
            $this->stderr("Parallelogram Cache isn't installed.\n");

            return ExitCode::UNAVAILABLE;
        }

        $settings = $plugin->getSettings();
        $stamp    = Services::stamp($settings);
        $purged   = $this->force
            ? Services::deployer($settings)->redeploy($stamp)
            : Services::deployer($settings)->deploy($stamp);

        if (null === $purged) {
            $this->stdout("Build {$stamp->value} is already deployed; nothing purged.\n");

            return ExitCode::OK;
        }

        $this->stdout("Build {$stamp->value}: purged {$purged} cached page(s).\n");

        if ($settings->edgeCaching) {
            EdgePurges::queueSafely(EdgeServices::purges(), new EdgePurge([EdgeServices::tags($settings)->all()]));
            $this->stdout("Queued purging every page from Cloudflare.\n");
        }

        if (! $this->noWarm) {
            Queue::push(new WarmJob(['batchSize' => $settings->warmBatchSize]));
            $this->stdout("Queued warming the cache.\n");
        }

        return ExitCode::OK;
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function options($actionID): array
    {
        return [...parent::options($actionID), 'force', 'noWarm'];
    }
}
