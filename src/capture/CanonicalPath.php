<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use function ltrim;
use function preg_match;
use function preg_quote;
use function str_starts_with;
use function trim;

/**
 * Works with Craft's `pageTrigger`: puts the page segment (`/p2`) back on a
 * path, takes it off again, and says whether a path is the one an element's
 * own URI gives, letter case included.
 *
 * A scanner asking for `/NEWS/p2` gets the same page as `/news/p2` (Craft
 * finds URIs whatever their case), so only the element's own spelling is
 * stored; every other spelling renders uncached.
 *
 * @api
 */
final readonly class CanonicalPath
{
    /**
     * The URI Craft gives the homepage.
     */
    private const string HOMEPAGE_URI = '__home__';

    public function __construct(
        private string $pageTrigger,
    ) {}

    /**
     * Whether a request path (with its page segment, if any) is the one the
     * matched element's URI gives. With no element, or one without a URI,
     * there's nothing to compare, so any path passes.
     */
    public function isCanonical(string $path, ?string $elementUri, int $pageNum): bool
    {
        if (null === $elementUri) {
            return true;
        }

        $uri = self::HOMEPAGE_URI === $elementUri ? '' : trim($elementUri, characters: '/');

        return $this->paged($uri, $pageNum) === $path;
    }

    /**
     * The path with the page segment put back, as nginx looks for it. A
     * first page, or a site that pages by query string, keeps the path as
     * it is.
     */
    public function paged(string $path, int $pageNum): string
    {
        if ($pageNum <= 1 || $this->pagesByQuery()) {
            return $path;
        }

        $segment = ltrim($this->pageTrigger, characters: '/') . $pageNum;

        return '' === $path ? $segment : "{$path}/{$segment}";
    }

    /**
     * The query parameter that holds the page number, when the site pages by
     * query string (`?page`), so it is always cached as a variant.
     */
    public function queryParam(): ?string
    {
        return $this->pagesByQuery() ? trim($this->pageTrigger, characters: '?=') : null;
    }

    /**
     * Splits a stored path into the URI Craft routes and the page number,
     * the way Craft reads the page segment.
     *
     * @return array{string, int}
     */
    public function split(string $path): array
    {
        if ($this->pagesByQuery()) {
            return [$path, 1];
        }

        $trigger = preg_quote(ltrim($this->pageTrigger, characters: '/'), delimiter: '/');

        $match = [];

        if (1 !== preg_match("/^(?:(.*)\\/)?{$trigger}(\\d+)$/", $path, $match)) {
            return [$path, 1];
        }

        return [$match[1] ?? '', (int) ($match[2] ?? 1)];
    }

    private function pagesByQuery(): bool
    {
        return str_starts_with($this->pageTrigger, '?');
    }
}
