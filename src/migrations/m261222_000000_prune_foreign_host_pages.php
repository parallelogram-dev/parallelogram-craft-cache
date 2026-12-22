<?php

declare(strict_types=1);

namespace parallelogram\cache\migrations;

use craft\db\Migration;
use craft\db\Query;
use Override;
use parallelogram\cache\craft\DbPendingPurges;
use parallelogram\cache\craft\HostServices;
use parallelogram\cache\Plugin;
use parallelogram\cache\store\StorageException;

use function count;

/**
 * Removes pages stored under a host the site doesn't own, and the purges
 * waiting for them. Cloudflare refuses a purge for a host outside the
 * zone, so one such URL failed every purge job that carried it.
 *
 * @internal
 */
final class m261222_000000_prune_foreign_host_pages extends Migration
{
    #[Override]
    public function safeDown(): bool
    {
        echo "    > Removed pages are rendered again on their next visit; there's nothing to restore.\n";

        return true;
    }

    /**
     * @throws StorageException When cached files can't be deleted.
     * @throws \yii\base\Exception When a secrets file can't be read.
     */
    #[Override]
    public function safeUp(): bool
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin) {
            return true;
        }

        $settings = $plugin->getSettings();
        $pruned   = count(HostServices::pruner($settings)->prune());
        $hosts    = HostServices::rules($settings);
        $waiting  = 0;

        if ($hosts->isRestricted()) {
            /** @var list<array{id: int|string, value: string}> $urls */
            $urls = (new Query())->select(['id', 'value'])
                ->from(DbPendingPurges::TABLE)
                ->where(['kind' => 'url'])
                ->all();

            foreach ($urls as $row) {
                if ($hosts->allowsUrl($row['value'])) {
                    continue;
                }

                $this->delete(DbPendingPurges::TABLE, ['id' => $row['id']]);
                ++$waiting;
            }
        }

        echo "    > Removed {$pruned} cached page(s) and {$waiting} waiting purge(s) for hosts the site doesn't own.\n";

        return true;
    }
}
