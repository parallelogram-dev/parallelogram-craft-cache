<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use DateTimeImmutable;
use Override;
use parallelogram\cache\sweep\SweepStateInterface;

/**
 * The sweep's times, kept in memory for unit tests.
 *
 * @internal
 */
final class InMemorySweepState implements SweepStateInterface
{
    /**
     * @var array<string, DateTimeImmutable>
     */
    public array $times = [];

    #[Override]
    public function get(string $name): ?DateTimeImmutable
    {
        return $this->times[$name] ?? null;
    }

    #[Override]
    public function set(string $name, DateTimeImmutable $at): void
    {
        $this->times[$name] = $at;
    }
}
