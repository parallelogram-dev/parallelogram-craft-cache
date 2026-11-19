<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use Closure;

/**
 * Warns about a page that's about to be cached with a real CSRF token in it.
 * The page is still cached; the warning names the URL so its template can
 * switch to `pCache.csrfInput()`.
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

    public function check(string $url, string $html): void
    {
        if ($this->csrf->found($html)) {
            ($this->warn)(
                "{$url} was cached with a CSRF token in it, so its forms will fail for other visitors. Use {{ pCache.csrfInput() }} instead of {{ csrfInput() }}.",
            );
        }
    }
}
