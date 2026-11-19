<?php

declare(strict_types=1);

namespace parallelogram\cache\sweep;

use DateTimeImmutable;

/**
 * When the sweep last did each of its jobs, kept between runs.
 *
 * @api
 */
interface SweepStateInterface
{
    public function get(string $name): ?DateTimeImmutable;

    public function set(string $name, DateTimeImmutable $at): void;
}
