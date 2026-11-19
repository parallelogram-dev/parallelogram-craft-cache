<?php

declare(strict_types=1);

namespace parallelogram\cache\migrations;

use craft\db\Migration;
use craft\db\Table;
use Override;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\craft\DbPendingPurges;
use parallelogram\cache\craft\DbPendingUrls;
use parallelogram\cache\craft\DbSweepState;

/**
 * Creates the page index (one row per cached page, and the tags each page
 * used), the list of URLs waiting to be warmed again, the times the sweep
 * last ran, and the tags and URLs waiting to be purged from Cloudflare. Uninstalling drops them. Each table is created only when
 * it's missing.
 *
 * @internal
 */
final class Install extends Migration
{
    #[Override]
    public function safeDown(): bool
    {
        $this->dropTableIfExists(DbPendingPurges::TABLE);
        $this->dropTableIfExists(DbSweepState::TABLE);
        $this->dropTableIfExists(DbPendingUrls::TABLE);
        $this->dropTableIfExists(DbPageIndex::TAGS);
        $this->dropTableIfExists(DbPageIndex::PAGES);

        return true;
    }

    #[Override]
    public function safeUp(): bool
    {
        if (! $this->db->tableExists(DbPageIndex::PAGES)) {
            $this->createPageIndex();
        }

        if (! $this->db->tableExists(DbPendingUrls::TABLE)) {
            $this->createTable(DbPendingUrls::TABLE, [
                'id'          => $this->primaryKey(),
                'urlHash'     => $this->char(40)->notNull(),
                'url'         => $this->text()->notNull(),
                'dateCreated' => $this->dateTime()->notNull(),
            ]);
            $this->createIndex(null, DbPendingUrls::TABLE, ['urlHash'], unique: true);
        }

        if (! $this->db->tableExists(DbSweepState::TABLE)) {
            $this->createTable(DbSweepState::TABLE, [
                'name' => $this->string(64)->notNull(),
                'at'   => $this->dateTime()->notNull(),
                'PRIMARY KEY([[name]])',
            ]);
        }

        if (! $this->db->tableExists(DbPendingPurges::TABLE)) {
            $this->createTable(DbPendingPurges::TABLE, [
                'id'          => $this->primaryKey(),
                'hash'        => $this->char(40)->notNull(),
                'kind'        => $this->string(3)->notNull(),
                'value'       => $this->text()->notNull(),
                'dateCreated' => $this->dateTime()->notNull(),
            ]);
            $this->createIndex(null, DbPendingPurges::TABLE, ['hash'], unique: true);
            $this->createIndex(null, DbPendingPurges::TABLE, ['kind'], unique: false);
        }

        return true;
    }

    private function createPageIndex(): void
    {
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
    }
}
