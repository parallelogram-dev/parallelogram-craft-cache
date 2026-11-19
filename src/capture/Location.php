<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use function preg_replace;

/**
 * Where a request was made: its scheme, host (with a non-standard port
 * appended, as `host_8080`), path (without leading or trailing slashes) and
 * query parameters.
 *
 * @api
 */
final readonly class Location
{
    /**
     * @param array<array-key, mixed> $query
     */
    public function __construct(
        public string $scheme,
        public string $host,
        public string $path,
        public array $query = [],
    ) {}

    /**
     * The page's absolute URL, with the given (already normalised) query
     * string when there is one. A non-standard port is written back as
     * `host:port`.
     */
    public function url(string $queryString = ''): string
    {
        $host = (string) preg_replace('/_(\d+)$/', replacement: ':$1', subject: $this->host);
        $url  = "{$this->scheme}://{$host}/{$this->path}";

        return '' === $queryString ? $url : "{$url}?{$queryString}";
    }
}
