<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Trait;

use craft\helpers\Db;
use parallelogram\cache\craft\DbPageIndex;
use yii\db\Exception;

use function is_dir;
use function mkdir;

/**
 * For tests that warm pages through the real render script, which boots the
 * sandbox site in another process: that process needs the web root's
 * cpresources folder (the sandbox's home page publishes Craft's own assets),
 * and the page records it commits outlive the test's rolled-back
 * transaction, so they're deleted afterwards.
 *
 * @internal
 */
trait RendersPagesTrait
{
    /**
     * @throws Exception
     */
    private static function forgetRenderedPages(): void
    {
        Db::delete(DbPageIndex::PAGES, ['like', 'url', 'http://localhost/%', false]);
    }

    private static function prepareWebRoot(string $webRoot): void
    {
        if (! is_dir("{$webRoot}/cpresources")) {
            mkdir("{$webRoot}/cpresources", permissions: 0o775, recursive: true);
        }
    }
}
