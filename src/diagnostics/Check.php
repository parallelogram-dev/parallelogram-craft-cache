<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * One line of the diagnostics page: what was checked, how it came out, what
 * that means, and any examples worth listing.
 *
 * @api
 */
final readonly class Check
{
    /**
     * @param list<string> $details
     */
    public function __construct(
        public string $title,
        public CheckStatus $status,
        public string $message,
        public array $details = [],
    ) {}
}
