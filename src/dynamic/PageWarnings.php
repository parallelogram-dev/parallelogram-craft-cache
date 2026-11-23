<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use Closure;

use function preg_match;
use function trim;

/**
 * Keeps a page out of the cache when storing it would give one visitor's
 * response to everyone: when it holds a real CSRF token, or when its
 * response says not to store it (`Cache-Control` with `no-store`,
 * `no-cache` or `private`, as Craft sends when a template renders a CSRF
 * token without `asyncCsrfInputs`). Each refusal is a warning naming the
 * URL.
 *
 * @internal
 */
final readonly class PageWarnings
{
    /**
     * @param Closure(string): void $warn
     */
    public function __construct(
        private CsrfTokenScan $csrf,
        private Closure $warn,
    ) {}

    private static function forbidsStoring(string $cacheControl): bool
    {
        return 1 === preg_match('/(?:^|,)\s*(?:no-store|no-cache|private)\s*(?:[,=]|$)/i', $cacheControl);
    }

    /**
     * Whether the page may be stored.
     *
     * @param string $cacheControl The response's `Cache-Control` header, or '' when it has none.
     */
    public function allows(string $url, string $html, string $cacheControl = ''): bool
    {
        if ($this->csrf->found($html)) {
            ($this->warn)(
                "{$url} wasn't cached: it holds a CSRF token, so its forms would fail for other visitors. Turn on Craft's asyncCsrfInputs, or use {{ pCache.csrfInput() }} instead of {{ csrfInput() }}.",
            );

            return false;
        }

        if (self::forbidsStoring($cacheControl)) {
            ($this->warn)("{$url} wasn't cached: its response says “Cache-Control: " . trim($cacheControl) . '”.');

            return false;
        }

        return true;
    }
}
