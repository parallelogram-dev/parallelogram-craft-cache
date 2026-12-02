<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\base\Element;
use craft\errors\SiteNotFoundException;
use craft\web\Request;
use craft\web\UrlManager;
use parallelogram\cache\capture\CanonicalPath;
use parallelogram\cache\capture\Location;
use parallelogram\cache\capture\RequestKind;
use yii\base\InvalidConfigException;

use function in_array;
use function is_int;
use function parse_url;
use function strtolower;
use function trim;

use const PHP_URL_PATH;
use const PHP_URL_PORT;

/**
 * Reads the facts that caching decisions need from Craft's request.
 *
 * @internal
 */
final class RequestReader
{
    /**
     * Whether the request's path is the matched element's own URI, letter
     * case included, once Craft has routed it. Requests no element matched
     * (custom routes) always pass.
     *
     * @param string|null $pageTrigger Craft's `pageTrigger` setting, read from
     *                                 the general config when not given.
     *
     * @throws InvalidConfigException When the path can't be read.
     */
    public static function isCanonical(Request $request, ?string $pageTrigger = null): bool
    {
        $urlManager = Craft::$app->getUrlManager();
        $element    = $urlManager instanceof UrlManager ? $urlManager->getMatchedElement() : null;

        if (! $element instanceof Element) {
            return true;
        }

        return self::canonicalPath($pageTrigger)
            ->isCanonical(
                self::sitePath($request, $pageTrigger),
                $element->uri,
                $request->getPageNum(),
            );
    }

    public static function kind(Request $request, string $bypassCookie): RequestKind
    {
        return new RequestKind(
            $request->getMethod(),
            $request->getIsSiteRequest(),
            $request->getIsActionRequest(),
            $request->getIsPreview() || $request->getHadToken() || null !== $request->getPreviewParam(),
            BypassCookie::sentWith($request, $bypassCookie),
        );
    }

    /**
     * The request's location. The scheme follows Craft (so `X-Forwarded-Proto`
     * counts). A port other than 80 or 443 is kept with the host only when
     * the visitor's `Host` header names it, as the page's absolute URLs then
     * carry it; the port the server listens on behind a proxy doesn't count,
     * which matches the nginx include.
     *
     * Craft takes the page segment (`/p2`) off the path it routes with, so it
     * is put back here: each page of a listing is cached as its own file, at
     * the path nginx looks for. Query-string pagination needs nothing, as the
     * page stays in the query.
     *
     * Craft also takes the path of the site's base URL off the path it routes
     * with (`/en` for a site at `https://example.com/en`), so that is put
     * back too. Without it, two sites that differ only in that path would
     * share every cached file, and nginx would never find them.
     *
     * @param string|null $pageTrigger Craft's `pageTrigger` setting, read from
     *                                 the general config when not given.
     * @param string|null $basePath    The path of the site's base URL, read from
     *                                 the current site when not given.
     *
     * @throws InvalidConfigException When the path can't be read.
     */
    public static function location(Request $request, ?string $pageTrigger = null, ?string $basePath = null): Location
    {
        $host = strtolower((string) $request->getHostName());
        $port = parse_url((string) $request->getHostInfo(), PHP_URL_PORT);

        if (is_int($port) && ! in_array($port, [80, 443], strict: true)) {
            $host .= "_{$port}";
        }

        return new Location(
            $request->getIsSecureConnection() ? 'https' : 'http',
            $host,
            self::join(
                trim($basePath ?? self::currentBasePath(), characters: '/'),
                self::sitePath($request, $pageTrigger),
            ),
            $request->getQueryParamsWithoutPath(),
        );
    }

    private static function canonicalPath(?string $pageTrigger): CanonicalPath
    {
        return new CanonicalPath($pageTrigger ?? Craft::$app->getConfig()->getGeneral()->getPageTrigger());
    }

    /**
     * The path of the current site's base URL, or none when Craft has no
     * current site (a console command, say).
     */
    private static function currentBasePath(): string
    {
        try {
            $baseUrl = Craft::$app->getSites()->getCurrentSite()->getBaseUrl();
        } catch (SiteNotFoundException) {
            return '';
        }

        return (string) parse_url((string) $baseUrl, PHP_URL_PATH);
    }

    /**
     * Joins the site's base path and the path within it, leaving out
     * whichever is empty.
     */
    private static function join(string $base, string $path): string
    {
        if ('' === $base) {
            return $path;
        }

        return '' === $path ? $base : "{$base}/{$path}";
    }

    /**
     * The request's path as Craft routes it: relative to the site's base URL,
     * with the page segment put back.
     *
     * @throws InvalidConfigException When the path can't be read.
     */
    private static function sitePath(Request $request, ?string $pageTrigger): string
    {
        return self::canonicalPath($pageTrigger)
            ->paged(
                trim($request->getPathInfo(), characters: '/'),
                $request->getPageNum(),
            );
    }
}
