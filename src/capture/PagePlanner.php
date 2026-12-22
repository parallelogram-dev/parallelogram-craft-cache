<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use parallelogram\cache\support\Lists;

use function explode;
use function sha1;
use function str_contains;

/**
 * Decides whether a page at a location can be cached, and if so where its
 * file goes. A host the site doesn't own is never cached.
 *
 * Files sit under `{scheme}/{host}/{path}/`, which the generated nginx
 * include can find from the request alone: `index.html` for the page itself
 * (also served when only ignored parameters are present), and
 * `index~{sha1}.html` for each combination of allowlisted parameters, which
 * nginx can't work out, so PHP serves those.
 *
 * @api
 */
final readonly class PagePlanner
{
    public function __construct(
        private UriRules $uris,
        private QueryRules $queries,
        private HostRules $hosts = new HostRules(),
    ) {}

    /**
     * Rejects anything that could climb out of the cache folder or confuse
     * the file system: empty, `.` or `..` path segments, a host with a
     * slash, and NUL bytes.
     */
    private static function isSafe(Location $location): bool
    {
        if ('' === $location->host || str_contains($location->host, '/') || str_contains($location->host, '..')) {
            return false;
        }

        if ('' === $location->path) {
            return true;
        }

        return ! Lists::any(
            explode('/', $location->path),
            static fn(string $segment): bool => '' === $segment
            || '.' === $segment
            || '..' === $segment
            || str_contains($segment, "\0"),
        );
    }

    public function plan(Location $location, string $siteUid): ?PlannedPage
    {
        if (
            ! self::isSafe($location)
            || ! $this->hosts->allows($location->host)
            || ! $this->uris->allows($siteUid, $location->path)
        ) {
            return null;
        }

        $decision = $this->queries->decide($location->query);
        $folder   = '' === $location->path
            ? "{$location->scheme}/{$location->host}"
            : "{$location->scheme}/{$location->host}/{$location->path}";

        if (QueryKind::Bypass === $decision->kind) {
            return null;
        }

        return QueryKind::Variant === $decision->kind
            ? new PlannedPage("{$folder}/index~" . sha1($decision->query) . '.html', $location->url($decision->query))
            : new PlannedPage("{$folder}/index.html", $location->url());
    }
}
