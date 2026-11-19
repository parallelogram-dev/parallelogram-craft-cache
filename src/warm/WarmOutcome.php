<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

/**
 * The result of warming one URL, with a short reason when it isn't cached.
 *
 * @api
 */
final readonly class WarmOutcome
{
    public function __construct(
        public string $url,
        public WarmStatus $status,
        public string $detail = '',
    ) {}

    public static function cached(string $url): self
    {
        return new self($url, WarmStatus::Cached);
    }

    public static function failed(string $url, string $detail): self
    {
        return new self($url, WarmStatus::Failed, $detail);
    }

    public static function notCached(string $url, string $detail): self
    {
        return new self($url, WarmStatus::NotCached, $detail);
    }
}
