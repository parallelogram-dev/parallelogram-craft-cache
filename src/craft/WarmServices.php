<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use parallelogram\cache\models\Settings;
use parallelogram\cache\warm\PhpBinary;
use parallelogram\cache\warm\ProjectPaths;
use parallelogram\cache\warm\SubprocessRenderer;
use parallelogram\cache\warm\Warmer;

use function assert;
use function dirname;

use const PHP_BINARY;
use const PHP_SAPI;

/**
 * Builds the warming services from the plugin's settings and Craft's
 * components.
 *
 * @internal
 */
final class WarmServices
{
    public static function pending(): DbPendingUrls
    {
        return new DbPendingUrls();
    }

    public static function refreshes(Settings $settings): Refreshes
    {
        $cache = Craft::$app->getCache();
        assert(null !== $cache, description: 'Craft always configures a cache component.');

        return new Refreshes(
            self::pending(),
            $cache,
            $settings->refreshDelay,
            $settings->warmBatchSize,
        );
    }

    public static function renderer(Settings $settings): SubprocessRenderer
    {
        return new SubprocessRenderer(
            PhpBinary::resolve($settings->phpBinary, PHP_SAPI, PHP_BINARY),
            dirname(__DIR__, levels: 2) . '/bin/render-page.php',
            new ProjectPaths(
                Craft::getAlias('@root'),
                Services::webRoot(),
                Craft::$app->getConfig()->getGeneral()->pathParam ?? 'p',
            ),
            $settings->warmTimeout,
        );
    }

    public static function warmer(Settings $settings): Warmer
    {
        return new Warmer(self::renderer($settings));
    }
}
