<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\db\Query;
use craft\helpers\Db;
use DateTimeImmutable;
use Override;
use parallelogram\cache\support\Dates;
use parallelogram\cache\sweep\SweepStateInterface;
use yii\db\Exception;

/**
 * When the sweep last ran each of its jobs, in a small table of named times.
 *
 * @internal
 */
final readonly class DbSweepState implements SweepStateInterface
{
    public const string TABLE = '{{%pcache_state}}';

    #[Override]
    public function get(string $name): ?DateTimeImmutable
    {
        return Dates::fromDb(
            (new Query())->select(['at'])
                ->from(self::TABLE)
                ->where(['name' => $name])
                ->scalar(),
        );
    }

    /**
     * @throws Exception
     */
    #[Override]
    public function set(string $name, DateTimeImmutable $at): void
    {
        Db::upsert(self::TABLE, ['name' => $name, 'at' => Db::prepareDateForDb($at)]);
    }
}
