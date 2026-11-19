<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\db\Query;
use craft\helpers\Db;
use Override;
use parallelogram\cache\support\Row;
use parallelogram\cache\warm\PendingUrlsInterface;
use yii\db\Exception;

use function array_diff_key;
use function array_flip;
use function array_keys;
use function array_map;
use function sha1;
use function strval;

use const SORT_ASC;

/**
 * URLs waiting to be warmed again after a purge. Adding a URL that's already
 * waiting does nothing, so a burst of saves queues each page once.
 *
 * @internal
 */
final readonly class DbPendingUrls implements PendingUrlsInterface
{
    public const string TABLE = '{{%pcache_pending}}';

    /**
     * @throws Exception
     */
    #[Override]
    public function add(array $urls): void
    {
        $byHash = [];

        foreach ($urls as $url) {
            $byHash[sha1($url)] = $url;
        }

        if ([] === $byHash) {
            return;
        }

        $waiting = (new Query())->select(['urlHash'])
            ->from(self::TABLE)
            ->where(['urlHash' => array_keys($byHash)])
            ->column();
        $new = array_diff_key($byHash, array_flip(array_map(strval(...), $waiting)));

        if ([] === $new) {
            return;
        }

        $rows = [];

        foreach ($new as $hash => $url) {
            $rows[] = [$hash, $url];
        }

        Db::batchInsert(self::TABLE, ['urlHash', 'url'], $rows);
    }

    #[Override]
    public function count(): int
    {
        return (int) (new Query())->from(self::TABLE)
            ->count();
    }

    /**
     * @throws Exception
     */
    #[Override]
    public function take(int $limit): array
    {
        $rows = (new Query())->select(['id', 'url'])
            ->from(self::TABLE)
            ->orderBy(['id' => SORT_ASC])
            ->limit($limit)
            ->all();

        $ids  = [];
        $urls = [];

        /** @var array<array-key, mixed> $row */
        foreach ($rows as $row) {
            $ids[]  = Row::int($row, key: 'id');
            $urls[] = Row::string($row, key: 'url');
        }

        if ([] !== $ids) {
            Db::delete(self::TABLE, ['id' => $ids]);
        }

        return $urls;
    }
}
