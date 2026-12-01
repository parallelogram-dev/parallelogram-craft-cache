<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use parallelogram\cache\capture\CanonicalPath;
use parallelogram\cache\models\Settings;
use parallelogram\cache\prune\Pruner;

/**
 * Builds the pruner from the plugin's settings and Craft's `pageTrigger`.
 *
 * @internal
 */
final class PruneServices
{
    public static function pruner(Settings $settings): Pruner
    {
        $pageTrigger = Craft::$app->getConfig()->getGeneral()->getPageTrigger();

        return new Pruner(
            Services::index(),
            Services::purger($settings),
            $settings->queryRules($pageTrigger),
            new CanonicalPath($pageTrigger),
            new ElementUris(),
        );
    }
}
