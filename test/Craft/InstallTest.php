<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\migrations\Install;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Drops and recreates the plugin's tables in the test install, outside any
 * transaction (table changes commit straight away), and leaves them in
 * place.
 *
 * @internal
 */
#[CoversClass(Install::class)]
#[Group('integration')]
#[Group('craft')]
final class InstallTest extends TestCase
{
    private static function tablesExist(): bool
    {
        $db = Craft::$app->getDb();

        return (
            null !== $db->getTableSchema(DbPageIndex::PAGES, refresh: true)
                && null !== $db->getTableSchema(DbPageIndex::TAGS, refresh: true)
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function dropsAndRecreatesThePageIndex(): void
    {
        $migration = new Install(['compact' => true]);
        $migration->safeDown();
        $dropped = ! self::tablesExist();
        $migration->safeUp();

        static::assertSame([true, true], [$dropped, self::tablesExist()]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesExistingTablesAlone(): void
    {
        static::assertSame([true, true], [(new Install(['compact' => true]))->safeUp(), self::tablesExist()]);
    }
}
