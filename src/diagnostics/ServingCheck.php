<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

use parallelogram\cache\capture\CacheHeader;

use function str_contains;

/**
 * Whether cached pages are served as they should be, judged from requesting
 * one cached URL as a visitor, and again with the bypass cookie: by nginx
 * itself, or with edge caching on, by PHP with the headers Cloudflare caches
 * and purges by.
 *
 * @api
 */
final class ServingCheck
{
    public const string TITLE = 'Serving';

    /**
     * The same check with edge caching on, where PHP sends every cached page.
     *
     * @param ProbeResponse|null $plain    The page requested as a visitor; null when it couldn't be reached.
     * @param ProbeResponse|null $bypassed The page requested with the bypass cookie.
     */
    public static function edge(string $url, ?ProbeResponse $plain, ?ProbeResponse $bypassed): Check
    {
        if (null === $plain) {
            return self::unreachable($url);
        }

        $check = self::fromEdgeHeader($url, $plain);

        return CheckStatus::Ok === $check->status ? self::withBypass($check, $bypassed) : $check;
    }

    public static function nothingCached(): Check
    {
        return new Check(self::TITLE, CheckStatus::Info, 'Nothing is cached yet, so serving can\'t be tested.');
    }

    /**
     * @param ProbeResponse|null $plain    The page requested as a visitor; null when it couldn't be reached.
     * @param ProbeResponse|null $bypassed The page requested with the bypass cookie.
     */
    public static function of(string $url, ?ProbeResponse $plain, ?ProbeResponse $bypassed): Check
    {
        if (null === $plain) {
            return self::unreachable($url);
        }

        $check = self::fromHeader($url, $plain);

        return CheckStatus::Ok === $check->status ? self::withBypass($check, $bypassed) : $check;
    }

    private static function fromEdgeHeader(string $url, ProbeResponse $response): Check
    {
        return match (true) {
            $response->fromCloudflare                                    => new Check(
                self::TITLE,
                CheckStatus::Ok,
                "Cloudflare served {$url} from its cache.",
            ),
            str_contains($response->cacheHeader, CacheHeader::HIT_PHP)   => new Check(
                self::TITLE,
                CheckStatus::Ok,
                "PHP served {$url} from the cache, with the headers Cloudflare caches it by.",
            ),
            str_contains($response->cacheHeader, CacheHeader::HIT_NGINX) => new Check(
                self::TITLE,
                CheckStatus::Warning,
                "nginx served {$url} itself, so it went out without the Cache-Tag header Cloudflare purges by. "
                    . 'Regenerate the include with php craft p-cache/nginx now that edge caching is on.',
            ),
            default                                                      => self::notCached($url, $response),
        };
    }

    private static function fromHeader(string $url, ProbeResponse $response): Check
    {
        return match (true) {
            str_contains($response->cacheHeader, CacheHeader::HIT_NGINX) => new Check(
                self::TITLE,
                CheckStatus::Ok,
                "nginx served {$url} from the cache, without PHP.",
            ),
            str_contains($response->cacheHeader, CacheHeader::HIT_PHP)   => new Check(
                self::TITLE,
                CheckStatus::Warning,
                "PHP served {$url} from the cache: nginx isn't serving cached pages itself. Install the include "
                    . 'from php craft p-cache/nginx and the map from p-cache/nginx --http.',
            ),
            default                                                      => self::notCached($url, $response),
        };
    }

    private static function notCached(string $url, ProbeResponse $response): Check
    {
        return $response->hasStamp
            ? new Check(
                self::TITLE,
                CheckStatus::Warning,
                "{$url} came from the cache without an X-P-Cache header. Install the map from php craft p-cache/nginx "
                    . '--http, or check that the location serving it has no add_header of its own.',
            )
            : new Check(
                self::TITLE,
                CheckStatus::Warning,
                "{$url} wasn't served from the cache (status {$response->status}, X-P-Cache "
                    . "\"{$response->cacheHeader}\"). Something in front of the site, or the site itself, is answering.",
            );
    }

    private static function unreachable(string $url): Check
    {
        return new Check(
            self::TITLE,
            CheckStatus::Warning,
            "{$url} couldn't be requested from this server, so serving wasn't tested. Request it yourself and "
                . 'look at the X-P-Cache header.',
        );
    }

    private static function withBypass(Check $check, ?ProbeResponse $bypassed): Check
    {
        if (null === $bypassed || ! (str_contains($bypassed->cacheHeader, 'hit') || $bypassed->fromCloudflare)) {
            return $check;
        }

        if ($bypassed->fromCloudflare) {
            return new Check(
                self::TITLE,
                CheckStatus::Error,
                'Cloudflare served its cached copy to a visitor with the bypass cookie, so signed-in editors see '
                    . 'Cloudflare\'s copy rather than their latest changes. Add a Cloudflare Cache Rule that bypasses '
                    . 'the cache when the cookie contains p-cache-bypass, after the rule that caches pages.',
            );
        }

        return new Check(
            self::TITLE,
            CheckStatus::Error,
            'A visitor with the bypass cookie still got the cached page, so logged-in visitors see cached pages. '
                . 'Regenerate the nginx include if the cookie name changed.',
        );
    }
}
