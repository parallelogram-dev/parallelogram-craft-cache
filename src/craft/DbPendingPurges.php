<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\db\Query;
use craft\helpers\Db;
use Override;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\edge\PendingPurgesInterface;
use yii\db\Exception;

use function array_diff_key;
use function array_flip;
use function array_keys;
use function array_map;
use function array_values;
use function sha1;
use function strval;

use const SORT_ASC;

/**
 * Tags and URLs waiting to be purged from the edge, in one table. Adding
 * one that's already waiting does nothing.
 *
 * @internal
 */
final readonly class DbPendingPurges implements PendingPurgesInterface
{
    public const string TABLE = '{{%pcache_edgepurges}}';

    private const string TAG = 'tag';

    private const string URL = 'url';

    private static function hash(string $kind, string $value): string
    {
        return sha1("{$kind}:{$value}");
    }

    /**
     * @return array<string, array{string, string}> Rows by hash.
     */
    private static function rows(EdgePurge $purge): array
    {
        $rows = [];

        foreach ([self::TAG => $purge->tags, self::URL => $purge->urls] as $kind => $values) {
            foreach ($values as $value) {
                $rows[self::hash($kind, $value)] = [$kind, $value];
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private static function waiting(string $kind, int $limit): array
    {
        return array_values(array_map(
            strval(...),
            (new Query())->select(['value'])
                ->from(self::TABLE)
                ->where(['kind' => $kind])
                ->orderBy(['id' => SORT_ASC])
                ->limit($limit)
                ->column(),
        ));
    }

    /**
     * @throws Exception
     */
    #[Override]
    public function add(EdgePurge $purge): void
    {
        $rows = self::rows($purge);

        if ([] === $rows) {
            return;
        }

        $known = (new Query())->select(['hash'])
            ->from(self::TABLE)
            ->where(['hash' => array_keys($rows)])
            ->column();
        $new   = array_diff_key($rows, array_flip(array_map(strval(...), $known)));
        $batch = [];

        foreach ($new as $hash => [$kind, $value]) {
            $batch[] = [$hash, $kind, $value];
        }

        if ([] !== $batch) {
            Db::batchInsert(self::TABLE, ['hash', 'kind', 'value'], $batch);
        }
    }

    /**
     * @throws Exception
     */
    #[Override]
    public function done(EdgePurge $purge): void
    {
        $hashes = array_keys(self::rows($purge));

        if ([] !== $hashes) {
            Db::delete(self::TABLE, ['hash' => $hashes]);
        }
    }

    #[Override]
    public function peek(int $limit): EdgePurge
    {
        return new EdgePurge(self::waiting(self::TAG, $limit), self::waiting(self::URL, $limit));
    }
}
