<?php

declare(strict_types=1);

namespace parallelogram\cache\migrations;

use craft\db\Migration;
use Override;
use parallelogram\cache\craft\PruneServices;
use parallelogram\cache\Plugin;
use parallelogram\cache\store\StorageException;

use function count;

/**
 * Prunes the pages earlier versions stored for other spellings of a page
 * and for query strings that are no longer cached, such as `?page=` on a
 * site that pages by path.
 *
 * @internal
 */
final class m261201_000000_prune_non_canonical_pages extends Migration
{
    #[Override]
    public function safeDown(): bool
    {
        echo "    > Pruned pages are rendered again on their next visit; there's nothing to restore.\n";

        return true;
    }

    /**
     * @throws StorageException When cached files can't be deleted.
     */
    #[Override]
    public function safeUp(): bool
    {
        $plugin = Plugin::getInstance();

        if (null === $plugin) {
            return true;
        }

        $pruned = count(PruneServices::pruner($plugin->getSettings())->prune());

        echo "    > Pruned {$pruned} cached page(s) that are no longer stored.\n";

        return true;
    }
}
