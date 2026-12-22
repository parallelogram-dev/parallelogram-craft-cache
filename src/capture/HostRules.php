<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use function array_filter;
use function array_values;
use function in_array;
use function parse_url;
use function preg_replace;
use function str_contains;
use function strtolower;
use function trim;

use const PHP_URL_HOST;

/**
 * The hosts whose pages may be stored and purged: the site's own, so a
 * request that names another host (through `X-Forwarded-Host`, say) is
 * rendered but never cached.
 *
 * Hosts compare in lower case without a port. A trailing dot
 * (`example.com.`) is a different spelling that nginx treats as the same
 * host, and it doesn't match. An empty list allows every host, for a site
 * whose host can't be known.
 *
 * @api
 */
final readonly class HostRules
{
    /**
     * @var list<string>
     */
    private array $allowed;

    /**
     * @param list<string> $allowed Hosts or absolute URLs.
     */
    public function __construct(array $allowed = [])
    {
        $hosts = [];

        foreach ($allowed as $entry) {
            $host = self::hostOf($entry);

            if ('' !== $host && ! in_array($host, $hosts, strict: true)) {
                $hosts[] = $host;
            }
        }

        $this->allowed = $hosts;
    }

    /**
     * A host, or the host of an absolute URL, as the rules compare it. A
     * cache folder's `host_8080` counts as `host:8080`.
     */
    public static function hostOf(string $value): string
    {
        $value = trim($value);
        $host  = str_contains($value, '://') ? (string) parse_url($value, PHP_URL_HOST) : $value;

        return strtolower((string) preg_replace('/[:_]\d+$/', replacement: '', subject: $host));
    }

    public function allows(string $host): bool
    {
        return [] === $this->allowed || in_array(self::hostOf($host), $this->allowed, strict: true);
    }

    public function allowsUrl(string $url): bool
    {
        return $this->allows(self::hostOf($url));
    }

    public function isRestricted(): bool
    {
        return [] !== $this->allowed;
    }

    /**
     * The URLs of allowed hosts.
     *
     * @param list<string> $urls
     *
     * @return list<string>
     */
    public function only(array $urls): array
    {
        return array_values(array_filter($urls, $this->allowsUrl(...)));
    }
}
