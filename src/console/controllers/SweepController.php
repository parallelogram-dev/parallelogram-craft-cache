<?php

declare(strict_types=1);

namespace parallelogram\cache\console\controllers;

use craft\console\Controller;
use DateTimeImmutable;
use parallelogram\cache\craft\SweepServices;
use parallelogram\cache\Plugin;
use parallelogram\cache\store\StorageException;
use yii\console\ExitCode;

use function count;

/**
 * Purges pages for entries that went live or expired, deletes pages older
 * than the max age, and tidies orphaned files. Run it from cron every few
 * minutes.
 *
 * @internal
 */
final class SweepController extends Controller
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

        $result = SweepServices::run($plugin, new DateTimeImmutable());
        $aged   = count($result->agedUrls);

        $this->stdout("Entries that went live or expired: {$result->timedEntries}.\n");
        $this->stdout("Pages deleted for being older than {$plugin->getSettings()->maxAge} day(s): {$aged}.\n");

        if (null !== $result->orphans) {
            $this->stdout(
                "Orphans removed: {$result->orphans->rows} index row(s), {$result->orphans->files} file(s), "
                    . "{$result->orphans->temporaries} temporary file(s).\n",
            );
        }

        return ExitCode::OK;
    }
}
