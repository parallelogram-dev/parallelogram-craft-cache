<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\helpers\App;
use craft\models\Site;
use yii\base\Exception;

use function is_string;
use function preg_match;
use function rtrim;

/**
 * Gives `@web` a value on the command line, where there's no request to
 * read it from.
 *
 * Sites whose base URL is `@web` otherwise list `@web/…` URLs in console
 * requests, so warming, sweeping and queue runners can't render or purge
 * them. Nothing changes when `@web` already holds an absolute URL, or on
 * web requests, which always read it from the request.
 *
 * @internal
 */
final class ConsoleBaseUrl
{
    /**
     * Sets `@web` when it isn't absolute. Returns the URL it was set to, or
     * null when it was left alone.
     *
     * @param string      $setting  The `warmBaseUrl` setting, which may be `$ENV_VAR`.
     * @param string|null $fallback `DEFAULT_SITE_URL`, when it's set.
     * @param Site|null   $primary  The primary site.
     */
    public static function apply(string $setting, ?string $fallback, ?Site $primary): ?string
    {
        if (null !== self::absolute(Craft::getAlias('@web', throwException: false))) {
            return null;
        }

        $url =
            self::absolute(App::parseEnv($setting))
                ?? self::absolute($fallback)
                ?? self::absolute(self::primaryUrl($primary));

        if (null !== $url) {
            Craft::setAlias('@web', rtrim($url, characters: '/'));
        }

        return $url;
    }

    /**
     * Applies the plugin's setting, `DEFAULT_SITE_URL` and the primary site
     * in that order.
     *
     * @throws Exception When `DEFAULT_SITE_URL` can't be read.
     * @throws SiteNotFoundException When there's no primary site.
     */
    public static function fromSettings(string $setting): ?string
    {
        $primary = Craft::$app->getSites()->getPrimarySite();

        return self::apply($setting, self::absolute(App::env('DEFAULT_SITE_URL')), $primary);
    }

    private static function absolute(mixed $url): ?string
    {
        return is_string($url) && 1 === preg_match('~^https?://[^/]+~i', $url) ? $url : null;
    }

    private static function primaryUrl(?Site $primary): mixed
    {
        $raw = $primary?->getBaseUrl(parse: false);

        return null === $raw ? null : App::parseEnv($raw);
    }
}
