<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

use function in_array;
use function is_array;
use function parse_str;
use function parse_url;
use function strtolower;
use function trim;

/**
 * The server variables and query parameters a web server would give PHP for
 * a GET request to a URL, so Craft's web application can handle it as if a
 * visitor had asked for it.
 *
 * @api
 */
final readonly class RenderRequest
{
    /**
     * @param array<string, string>   $server
     * @param array<array-key, mixed> $get
     */
    private function __construct(
        public array $server,
        public array $get,
    ) {}

    /**
     * Whether a URL can be rendered: absolute http or https with a host.
     */
    public static function accepts(string $url): bool
    {
        return null !== self::fromUrl($url, new ProjectPaths(
            root: '',
            webRoot: '',
            pathParam: 'p',
        ));
    }

    /**
     * Null unless the URL is absolute http or https with a host.
     */
    public static function fromUrl(string $url, ProjectPaths $paths): ?self
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            return null;
        }

        $parts  += ['scheme' => '', 'host' => '', 'path' => '/', 'query' => ''];
        $scheme = strtolower($parts['scheme']);

        if ('' === $parts['host'] || ! in_array($scheme, ['http', 'https'], strict: true)) {
            return null;
        }

        $secure = 'https' === $scheme;
        $port   = (string) ($parts['port'] ?? ($secure ? 443 : 80));
        $params = [];
        parse_str($parts['query'], $params);

        return new self(
            [
                'HTTP_HOST'       => in_array($port, ['80', '443'], strict: true)
                    ? $parts['host']
                    : "{$parts['host']}:{$port}",
                'SERVER_NAME'     => $parts['host'],
                'SERVER_PORT'     => $port,
                'HTTPS'           => $secure ? 'on' : 'off',
                'REQUEST_METHOD'  => 'GET',
                'REQUEST_URI'     => '' === $parts['query'] ? $parts['path'] : "{$parts['path']}?{$parts['query']}",
                'QUERY_STRING'    => $parts['query'],
                'SCRIPT_NAME'     => '/index.php',
                'SCRIPT_FILENAME' => "{$paths->webRoot}/index.php",
            ],
            [...$params, $paths->pathParam => trim($parts['path'], characters: '/')],
        );
    }
}
