<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\warm;

use parallelogram\cache\warm\WarmOutcome;
use parallelogram\cache\warm\WarmStatus;
use parallelogram\cache\warm\WarmTally;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(WarmTally::class)]
#[CoversClass(WarmOutcome::class)]
#[Group('unit')]
final class WarmTallyTest extends TestCase
{
    private static function tally(): WarmTally
    {
        $tally = new WarmTally();
        $tally->add(WarmOutcome::cached('https://example.test/'));
        $tally->add(WarmOutcome::notCached('https://example.test/missing', detail: 'It answered with status 404.'));
        $tally->add(WarmOutcome::failed('https://example.test/broken', detail: 'Boom.'));
        $tally->add(WarmOutcome::cached('https://example.test/about'));

        return $tally;
    }

    #[Test]
    public function countsEachStatus(): void
    {
        $tally = self::tally();

        static::assertSame(
            [2, 1, 1],
            [
                $tally->count(WarmStatus::Cached),
                $tally->count(WarmStatus::NotCached),
                $tally->count(WarmStatus::Failed),
            ],
        );
    }

    #[Test]
    public function keepsTheOutcomesThatWerentCachedInOrder(): void
    {
        $urls = [];

        foreach (self::tally()->problems() as $problem) {
            $urls[] = "{$problem->url}: {$problem->detail}";
        }

        static::assertSame(
            ['https://example.test/missing: It answered with status 404.', 'https://example.test/broken: Boom.'],
            $urls,
        );
    }

    #[Test]
    public function summarisesTheCounts(): void
    {
        static::assertSame('2 cached, 1 not cacheable, 1 failed.', self::tally()->summary());
    }
}
