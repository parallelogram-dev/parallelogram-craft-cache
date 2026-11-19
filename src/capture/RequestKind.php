<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use function in_array;

/**
 * The facts about a request that decide whether a cached page may be served
 * for it or stored from it.
 *
 * @api
 */
final readonly class RequestKind
{
    public function __construct(
        public string $method,
        public bool $isSiteRequest,
        public bool $isActionRequest,
        public bool $isPreview,
        public bool $hasBypassCookie,
    ) {}

    /**
     * Whether a stored page may be sent in reply: as for storing, but HEAD
     * requests may be answered too.
     */
    public function canServe(): bool
    {
        return in_array($this->method, ['GET', 'HEAD'], strict: true) && $this->isOrdinaryPage();
    }

    /**
     * Whether the page this request renders may be stored: front-end GET
     * requests only, never actions, previews or tokens, and never for
     * visitors carrying the bypass cookie.
     */
    public function canStore(): bool
    {
        return 'GET' === $this->method && $this->isOrdinaryPage();
    }

    /**
     * Whether a stored page could have been sent, but the visitor's bypass
     * cookie stopped it.
     */
    public function isBypassed(): bool
    {
        return (
            $this->hasBypassCookie && in_array($this->method, ['GET', 'HEAD'], strict: true) && $this->isCacheablePage()
        );
    }

    private function isCacheablePage(): bool
    {
        return $this->isSiteRequest && ! $this->isActionRequest && ! $this->isPreview;
    }

    private function isOrdinaryPage(): bool
    {
        return $this->isCacheablePage() && ! $this->hasBypassCookie;
    }
}
