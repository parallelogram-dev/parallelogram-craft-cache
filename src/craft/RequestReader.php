<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\web\Request;
use parallelogram\cache\capture\Location;
use parallelogram\cache\capture\RequestKind;
use yii\base\InvalidConfigException;

use function in_array;
use function strtolower;
use function trim;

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
            $request->getCookies()->has($bypassCookie),
        );
    }

    /**
     * The request's location. The scheme follows Craft (so `X-Forwarded-Proto`
     * counts), and a port other than 80 or 443 is kept with the host, since
     * pages carry absolute URLs that include it.
     *
     * @throws InvalidConfigException When the path can't be read.
     */
    public static function location(Request $request): Location
    {
        $host = strtolower((string) $request->getHostName());
        $port = $request->getPort();

        if (! in_array($port, [80, 443], strict: true)) {
            $host .= "_{$port}";
        }

        return new Location(
            $request->getIsSecureConnection() ? 'https' : 'http',
            $host,
            trim($request->getPathInfo(), characters: '/'),
            $request->getQueryParamsWithoutPath(),
        );
    }
}
