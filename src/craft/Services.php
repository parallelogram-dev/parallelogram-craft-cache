<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\elements\GlobalSet;
use parallelogram\cache\capture\PagePlanner;
use parallelogram\cache\models\Settings;
use parallelogram\cache\nginx\NginxInclude;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\store\Deployer;
use parallelogram\cache\store\PageFiles;
use parallelogram\cache\store\Stamp;
use parallelogram\craftkit\craft\CraftTagCollector;
use yii\base\Exception;

use function is_string;
use function rtrim;

/**
 * Builds the plugin's services from its settings and Craft's components.
 *
 * @internal
 */
final class Services
{
    /**
     * Saving any global set purges every page: globals tend to appear on
     * all of them (footers, contact details), and aren't always loaded in a
     * way that tags the page.
     */
    public const array EVERYTHING_TAGS = [
        'element::' . GlobalSet::class,
        'element::' . GlobalSet::class . '::*',
    ];

    /**
     * @throws Exception When project config can't be read for the build stamp.
     */
    public static function capture(Settings $settings): Capture
    {
        return new Capture(
            new CraftTagCollector(Craft::$app->getElements()),
            self::files($settings),
            self::index(),
            self::stamp($settings),
            DynamicServices::warnings(),
        );
    }

    public static function deployer(Settings $settings): Deployer
    {
        return new Deployer(self::purger($settings), self::files($settings));
    }

    public static function files(Settings $settings): PageFiles
    {
        return new PageFiles(self::folder($settings));
    }

    /**
     * The cache folder's absolute path.
     */
    public static function folder(Settings $settings): string
    {
        return self::webRoot() . '/' . $settings->cacheFolder;
    }

    public static function index(): DbPageIndex
    {
        return new DbPageIndex();
    }

    public static function nginx(Settings $settings): NginxInclude
    {
        return new NginxInclude(
            $settings->cacheFolder,
            $settings->ignoredParams,
            $settings->bypassCookie,
            $settings->edgeCaching,
        );
    }

    /**
     * @throws Exception When a secrets file can't be read.
     */
    public static function planner(Settings $settings): PagePlanner
    {
        return new PagePlanner(
            $settings->uriRules(),
            $settings->queryRules(Craft::$app->getConfig()->getGeneral()->getPageTrigger()),
            HostServices::rules($settings),
        );
    }

    public static function purger(Settings $settings): Purger
    {
        return new Purger(self::index(), self::files($settings), self::EVERYTHING_TAGS);
    }

    /**
     * @throws Exception When project config can't be read.
     */
    public static function stamp(Settings $settings): Stamp
    {
        return Stamps::current($settings->stampVariable, Craft::$app->getProjectConfig());
    }

    /**
     * The web root, which console requests (the queue, deploy commands)
     * only know when `CRAFT_WEB_ROOT` is set; otherwise `@root/web`.
     */
    public static function webRoot(): string
    {
        $root = Craft::getAlias('@webroot', throwException: false);

        return rtrim(is_string($root) && '' !== $root ? $root : Craft::getAlias('@root') . '/web', characters: '/');
    }
}
