<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use craft\helpers\Db;
use DateTimeImmutable;
use Override;
use parallelogram\cache\craft\DbSweepState;
use parallelogram\cache\support\Dates;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(DbSweepState::class)]
#[UsesClass(Dates::class)]
#[Group('integration')]
#[Group('craft')]
final class DbSweepStateTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTheLatestTimeForEachName(): void
    {
        $state = new DbSweepState();
        $state->set('sweep', new DateTimeImmutable('2026-11-20T10:00:00+00:00'));
        $state->set('sweep', new DateTimeImmutable('2026-11-20T21:30:00+11:00'));

        static::assertEquals(
            [new DateTimeImmutable('2026-11-20T10:30:00+00:00'), null],
            [$state->get('sweep'), $state->get('orphans')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        Db::delete(DbSweepState::TABLE);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
