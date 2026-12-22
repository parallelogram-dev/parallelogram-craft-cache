<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\helpers\App;
use craft\models\Site;
use craft\web\Request;
use parallelogram\cache\edge\CloudflareApi;
use parallelogram\cache\edge\EdgePolicy;
use parallelogram\cache\edge\EdgePurger;
use parallelogram\cache\edge\EdgeTags;
use parallelogram\cache\models\Settings;
use yii\base\InvalidConfigException;

use function assert;
use function implode;
use function is_string;

/**
 * Builds the Cloudflare edge-caching services from the plugin's settings.
 *
 * @internal
 */
final class EdgeServices
{
    public static function api(Settings $settings): CloudflareApi
    {
        return new CloudflareApi(
            Craft::createGuzzleClient(),
            self::env($settings->cloudflareZoneId),
            self::env($settings->cloudflareApiToken),
        );
    }

    /**
     * @param list<string> $urls
     */
    public static function logDropped(array $urls): void
    {
        $list = implode(', ', $urls);

        Craft::warning(
            "Cloudflare refused these URLs, so they were dropped from the purge list: {$list}",
            category: 'p-cache',
        );
    }

    public static function pending(): DbPendingPurges
    {
        return new DbPendingPurges();
    }

    /**
     * The headers to send, or null while edge caching is off.
     */
    public static function policy(Settings $settings): ?EdgePolicy
    {
        return $settings->edgeCaching ? new EdgePolicy(self::tags($settings), $settings->edgeMaxAge) : null;
    }

    public static function purger(Settings $settings): EdgePurger
    {
        return new EdgePurger(
            self::pending(),
            self::api($settings),
            dropped: self::logDropped(...),
        );
    }

    public static function purges(): EdgePurges
    {
        $cache = Craft::$app->getCache();
        assert(null !== $cache, description: 'Craft always configures a cache component.');

        return new EdgePurges(self::pending(), $cache);
    }

    /**
     * Sets the edge headers on a site request's response, while edge caching
     * is on.
     *
     * @param string|null $served The cached page PHP is sending for the request, if any.
     *
     * @throws InvalidConfigException When the request's path can't be read.
     * @throws \yii\base\Exception When a secrets file can't be read.
     */
    public static function responses(
        Settings $settings,
        Capture $capture,
        Request $request,
        Site $site,
        ?string $served,
    ): ?EdgeResponses {
        $policy = self::policy($settings);

        if (null === $policy || ! $request->getIsSiteRequest()) {
            return null;
        }

        $page = null === $served
            ? null
            : Services::planner($settings)->plan(RequestReader::location($request), (string) $site->uid);

        return new EdgeResponses($policy, $capture, new DbPageTags(), (int) $site->id, $page);
    }

    public static function tags(Settings $settings): EdgeTags
    {
        return new EdgeTags($settings->edgeTagPrefix);
    }

    /**
     * A setting's value, with `$ENV_VAR` and aliases resolved.
     */
    private static function env(string $value): string
    {
        $parsed = App::parseEnv($value);

        return is_string($parsed) ? $parsed : '';
    }
}
