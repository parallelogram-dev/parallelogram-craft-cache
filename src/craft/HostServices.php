<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\helpers\App;
use parallelogram\cache\capture\HostRules;
use parallelogram\cache\models\Settings;
use parallelogram\cache\prune\HostPruner;

use function is_string;
use function str_contains;

/**
 * Builds the host rules from the plugin's settings and the sites' base URLs.
 *
 * @internal
 */
final class HostServices
{
    public static function pruner(Settings $settings): HostPruner
    {
        return new HostPruner(Services::index(), Services::purger($settings), self::rules($settings));
    }

    /**
     * The hosts whose pages may be cached: the `allowedHosts` setting, or
     * the hosts of the sites' base URLs. A base URL that isn't absolute
     * (`@web`) takes its host from the request, so no host can be refused.
     */
    public static function rules(Settings $settings): HostRules
    {
        $listed = [];

        foreach ($settings->allowedHosts as $host) {
            $parsed   = App::parseEnv($host);
            $listed[] = is_string($parsed) ? $parsed : '';
        }

        if ([] !== $listed) {
            return new HostRules($listed);
        }

        $urls = [];

        foreach (Craft::$app->getSites()->getAllSites() as $site) {
            $url = (string) $site->getBaseUrl();

            if (! str_contains($url, '://')) {
                return new HostRules();
            }

            $urls[] = $url;
        }

        return new HostRules($urls);
    }
}
