<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use DateInterval;
use DateTimeImmutable;
use parallelogram\cache\events\PagesPurgedEvent;
use parallelogram\cache\Plugin;
use parallelogram\cache\store\CacheFolderScan;
use parallelogram\cache\store\StorageException;
use parallelogram\cache\sweep\OrphanCleaner;
use parallelogram\cache\sweep\Sweeper;
use parallelogram\cache\sweep\SweepResult;

/**
 * Builds and runs the sweep from the plugin's settings. Pages deleted for
 * being too old are announced like any other purge, so they're warmed
 * again.
 *
 * @internal
 */
final class SweepServices
{
    /**
     * @throws StorageException
     */
    public static function run(Plugin $plugin, DateTimeImmutable $now): SweepResult
    {
        $settings = $plugin->getSettings();
        $index    = Services::index();
        $files    = Services::files($settings);
        $result   = (new Sweeper(
            new DbSweepState(),
            new TimedEntries(),
            $index,
            Services::purger($settings),
            new OrphanCleaner($index, $files, new CacheFolderScan(Services::folder($settings))),
        ))->sweep($now, $now->sub(new DateInterval("P{$settings->maxAge}D")));

        if ([] !== $result->agedUrls) {
            $plugin->trigger(Plugin::EVENT_AFTER_PURGE, new PagesPurgedEvent(['urls' => $result->agedUrls]));
        }

        return $result;
    }
}
