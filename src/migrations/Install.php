<?php

declare(strict_types=1);

namespace parallelogram\cache\migrations;

use craft\db\Migration;
use craft\db\Table;
use Override;
use parallelogram\cache\craft\DbPageIndex;

/**
 * Creates the page index: one row per cached page, and the tags each page
 * used. Uninstalling drops both.
 *
 * @internal
 */
final class Install extends Migration
{
    #[Override]
    public function safeDown(): bool
    {
        $this->dropTableIfExists(DbPageIndex::TAGS);
        $this->dropTableIfExists(DbPageIndex::PAGES);

        return true;
    }

    #[Override]
    public function safeUp(): bool
    {
        if ($this->db->tableExists(DbPageIndex::PAGES)) {
            return true;
        }

        $this->createTable(DbPageIndex::PAGES, [
            'id'          => $this->primaryKey(),
            'siteId'      => $this->integer()->notNull(),
            'pathHash'    => $this->char(40)->notNull(),
            'path'        => $this->text()->notNull(),
            'url'         => $this->text()->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid'         => $this->uid(),
        ]);
        $this->createIndex(null, DbPageIndex::PAGES, ['pathHash'], unique: true);
        $this->createIndex(null, DbPageIndex::PAGES, ['siteId'], unique: false);
        $this->addForeignKey(null, DbPageIndex::PAGES, ['siteId'], Table::SITES, ['id'], delete: 'CASCADE');

        $this->createTable(DbPageIndex::TAGS, [
            'pageId' => $this->integer()->notNull(),
            'tag'    => $this->string(255)->notNull(),
            'PRIMARY KEY([[pageId]], [[tag]])',
        ]);
        $this->createIndex(null, DbPageIndex::TAGS, ['tag'], unique: false);
        $this->addForeignKey(null, DbPageIndex::TAGS, ['pageId'], DbPageIndex::PAGES, ['id'], delete: 'CASCADE');

        return true;
    }
}
