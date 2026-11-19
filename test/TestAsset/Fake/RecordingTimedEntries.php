<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use DateTimeImmutable;
use Override;
use parallelogram\cache\sweep\TimedEntriesInterface;

/**
 * Remembers the spans of time it was asked about, and reports a fixed
 * number of entries for each.
 *
 * @internal
 */
final class RecordingTimedEntries implements TimedEntriesInterface
{
    /**
     * @var list<array{DateTimeImmutable, DateTimeImmutable}>
     */
    public array $spans = [];

    public function __construct(
        private readonly int $found = 0,
    ) {}

    #[Override]
    public function invalidate(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        $this->spans[] = [$from, $to];

        return $this->found;
    }
}
