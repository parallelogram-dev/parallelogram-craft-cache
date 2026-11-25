<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\web\Request;
use parallelogram\cache\capture\Location;
use parallelogram\cache\capture\RequestKind;
use yii\base\InvalidConfigException;

use function in_array;
use function is_int;
use function ltrim;
use function parse_url;
use function str_starts_with;
use function strtolower;
use function trim;

use const PHP_URL_PORT;

/**
 * Reads the facts that caching decisions need from Craft's request.
 *
 * @internal
 */
final class RequestReader
{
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
     * @param string|null $pageTrigger Craft's `pageTrigger` setting, read from
     *                                 the general config when not given.
     *
     * @throws InvalidConfigException When the path can't be read.
     */
    public static function location(Request $request, ?string $pageTrigger = null): Location
    {
        $host = strtolower((string) $request->getHostName());
        $port = parse_url((string) $request->getHostInfo(), PHP_URL_PORT);

        if (is_int($port) && ! in_array($port, [80, 443], strict: true)) {
            $host .= "_{$port}";
        }

        return new Location(
            $request->getIsSecureConnection() ? 'https' : 'http',
            $host,
            self::pagedPath(
                trim($request->getPathInfo(), characters: '/'),
                $request->getPageNum(),
                $pageTrigger ?? Craft::$app->getConfig()->getGeneral()->getPageTrigger(),
            ),
            $request->getQueryParamsWithoutPath(),
        );
    }

    private static function pagedPath(string $path, int $pageNum, string $pageTrigger): string
    {
        if ($pageNum <= 1 || str_starts_with($pageTrigger, '?')) {
            return $path;
        }

        $segment = ltrim($pageTrigger, characters: '/') . $pageNum;

        return '' === $path ? $segment : "{$path}/{$segment}";
    }
}
