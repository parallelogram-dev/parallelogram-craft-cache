<?php

declare(strict_types=1);

namespace parallelogram\cache\sweep;

use DateTimeImmutable;

/**
 * The span of time a sweep looks back over for entries that went live or
 * expired: since the last sweep, or on the first sweep since the oldest
 * page still cached (anything that changed before that was already
 * reflected when the page was rendered).
 *
 * @api
 */
final readonly class SweepWindow
{
    public function __construct(
        public ?DateTimeImmutable $from,
        public DateTimeImmutable $to,
    ) {}

    public static function between(
        ?DateTimeImmutable $lastRun,
        ?DateTimeImmutable $oldestPage,
        DateTimeImmutable $now,
    ): self {
        return new self($lastRun ?? $oldestPage, $now);
    }

    /**
     * Where the span starts, or null when there's nothing to look at: no
     * earlier sweep and no cached pages, or no time has passed.
     */
    public function start(): ?DateTimeImmutable
    {
        return null !== $this->from && $this->from < $this->to ? $this->from : null;
    }
}
