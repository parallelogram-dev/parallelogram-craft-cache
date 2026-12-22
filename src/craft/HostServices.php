<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\helpers\App;
use parallelogram\cache\capture\HostRules;
use parallelogram\cache\models\Settings;
use parallelogram\cache\prune\HostPruner;
use yii\base\Exception;

use function is_string;
use function str_contains;

/**
 * Builds the host rules from the plugin's settings and the sites' base URLs.
 *
 * @internal
 */
final class HostServices
{
    /**
     * @throws Exception When a secrets file can't be read.
     */
    public static function pruner(Settings $settings): HostPruner
    {
        return new HostPruner(Services::index(), Services::purger($settings), self::rules($settings));
    }

    /**
     * The hosts whose pages may be cached: those of the sites' base URLs.
     *
     * A base URL that isn't absolute (`@web`) takes its host from the
     * request, so it can't be checked. Such a site is held to the first
     * absolute URL among `PRIMARY_SITE_URL`, `DEFAULT_SITE_URL` and the
     * `warmBaseUrl` setting, and is unrestricted when there is none.
     *
     * @throws Exception When a secrets file can't be read.
     */
    public static function rules(Settings $settings): HostRules
    {
        $urls = [];

        foreach (Craft::$app->getSites()->getAllSites() as $site) {
            $url = (string) $site->getBaseUrl();

            if (! str_contains($url, '://')) {
                return self::fallback($settings);
            }

            $urls[] = $url;
        }

        return new HostRules($urls);
    }

    /**
     * @throws Exception When a secrets file can't be read.
     */
    private static function fallback(Settings $settings): HostRules
    {
        foreach (['PRIMARY_SITE_URL', 'DEFAULT_SITE_URL'] as $name) {
            $url = App::parseEnv("\${$name}");

            if (is_string($url) && str_contains($url, '://')) {
                return new HostRules([$url]);
            }
        }

        $warm = App::parseEnv($settings->warmBaseUrl);

        return is_string($warm) && str_contains($warm, '://') ? new HostRules([$warm]) : new HostRules();
    }
}
