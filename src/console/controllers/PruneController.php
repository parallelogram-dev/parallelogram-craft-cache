<?php

declare(strict_types=1);

namespace parallelogram\cache\console\controllers;

use craft\console\Controller;
use parallelogram\cache\craft\HostServices;
use parallelogram\cache\craft\PruneServices;
use parallelogram\cache\Plugin;
use parallelogram\cache\store\StorageException;
use yii\console\ExitCode;

use function count;

/**
 * Deletes stored pages that wouldn't be stored today: query strings with
 * parameters that are neither allowlisted nor ignored, and entry pages
 * stored under a spelling whose letter case differs from the entry's URI,
 * and pages stored under a host the site doesn't own.
 *
 * @internal
 */
final class PruneController extends Controller
{
    /**
     * @throws StorageException When cached files can't be deleted.
     * @throws \yii\base\Exception When a secrets file can't be read.
     */
    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin) {
            $this->stderr("Parallelogram Cache isn't installed.\n");

            return ExitCode::UNAVAILABLE;
        }

        $settings = $plugin->getSettings();
        $pruned   = count(PruneServices::pruner($settings)->prune()) + count(HostServices::pruner($settings)->prune());

        $this->stdout("Pages pruned: {$pruned}.\n");

        return ExitCode::OK;
    }
}
