<?php

declare(strict_types=1);

namespace parallelogram\cache\console\controllers;

use craft\console\Controller;
use parallelogram\cache\craft\PruneServices;
use parallelogram\cache\Plugin;
use parallelogram\cache\store\StorageException;
use yii\console\ExitCode;

use function count;

/**
 * Deletes stored pages that wouldn't be stored today: query strings with
 * parameters that are neither allowlisted nor ignored, and entry pages
 * stored under a spelling whose letter case differs from the entry's URI.
 *
 * @internal
 */
final class PruneController extends Controller
{
    /**
     * @throws StorageException When cached files can't be deleted.
     */
    public function actionIndex(): int
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin) {
            $this->stderr("Parallelogram Cache isn't installed.\n");

            return ExitCode::UNAVAILABLE;
        }

        $pruned = count(PruneServices::pruner($plugin->getSettings())->prune());

        $this->stdout("Pages pruned: {$pruned}.\n");

        return ExitCode::OK;
    }
}
