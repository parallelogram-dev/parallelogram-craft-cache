<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

/**
 * Counts what a warm achieved, keeping the outcomes that need attention.
 *
 * @api
 */
final class WarmTally
{
    private int $cached = 0;

    /**
     * @var list<WarmOutcome>
     */
    private array $problems = [];

    public function add(WarmOutcome $outcome): void
    {
        if (WarmStatus::Cached === $outcome->status) {
            ++$this->cached;

            return;
        }

        $this->problems[] = $outcome;
    }

    public function count(WarmStatus $status): int
    {
        if (WarmStatus::Cached === $status) {
            return $this->cached;
        }

        $count = 0;

        foreach ($this->problems as $problem) {
            if ($problem->status !== $status) {
                continue;
            }

            ++$count;
        }

        return $count;
    }

    /**
     * Outcomes that weren't cached, in the order they happened.
     *
     * @return list<WarmOutcome>
     */
    public function problems(): array
    {
        return $this->problems;
    }

    public function summary(): string
    {
        $notCached = $this->count(WarmStatus::NotCached);
        $failed    = $this->count(WarmStatus::Failed);

        return "{$this->cached} cached, {$notCached} not cacheable, {$failed} failed.";
    }
}
