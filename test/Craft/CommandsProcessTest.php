<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\helpers\Db;
use FilesystemIterator;
use Override;
use parallelogram\cache\console\controllers\DeployController;
use parallelogram\cache\console\controllers\NginxController;
use parallelogram\cache\console\controllers\PruneController;
use parallelogram\cache\console\controllers\SweepController;
use parallelogram\cache\console\controllers\WarmController;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\craft\DbSweepState;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\test\Trait\RunsCraftCommandsTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;

use function bin2hex;
use function is_dir;
use function random_bytes;
use function rmdir;
use function str_contains;
use function sys_get_temp_dir;
use function unlink;

/**
 * Runs the console commands as `php craft` processes against the test
 * install, with a temporary web root. Their coverage isn't recorded, since
 * they run in another process.
 *
 * @internal
 */
#[CoversClass(NginxController::class)]
#[CoversClass(DeployController::class)]
#[CoversClass(WarmController::class)]
#[CoversClass(SweepController::class)]
#[CoversClass(PruneController::class)]
#[Group('integration')]
#[Group('craft')]
final class CommandsProcessTest extends TestCase
{
    use RunsCraftCommandsTrait;

    private string $webRoot = '';

    /**
     * @throws Throwable
     */
    #[Test]
    public function printsAStandaloneInclude(): void
    {
        [$code, $output] = self::execute('p-cache/nginx --standalone');

        static::assertSame([0, true], [$code, str_contains($output, 'location / {')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function printsTheIncludeForASharedCraftConfig(): void
    {
        [$code, $output] = self::execute('p-cache/nginx');

        static::assertSame([0, true], [$code, str_contains($output, 'set $cache_path $p_cache_path;')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function printsTheMapForTheHttpBlock(): void
    {
        [$code, $output] = self::execute('p-cache/nginx --http');

        static::assertSame([0, true], [$code, str_contains($output, 'map $uri $p_cache_hit {')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function prunesAndSaysHowMany(): void
    {
        [$code, $output] = self::execute('p-cache/prune', ['CRAFT_WEB_ROOT' => $this->webRoot]);

        static::assertSame([0, true], [$code, str_contains($output, 'Pages pruned: ')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function prunesPagesStoredUnderAHostTheSiteDoesNotOwn(): void
    {
        $index = new DbPageIndex();
        $page  = new CachedPage(
            'https/rt.cindy.cat/swimmers/index.html',
            'https://rt.cindy.cat/swimmers',
            (int) Craft::$app->getSites()->getPrimarySite()->id,
        );
        $index->record($page, ['element::1']);

        try {
            [$code, $output] = self::execute('p-cache/prune', ['CRAFT_WEB_ROOT' => $this->webRoot]);
        } finally {
            $index->remove([$page]);
        }

        static::assertSame([0, true], [$code, str_contains($output, 'Pages pruned: 1.')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesOnceForEachNewBuild(): void
    {
        $environment = ['CRAFT_WEB_ROOT' => $this->webRoot];
        $arguments   = 'p-cache/deploy --no-warm';

        [, $first] = self::execute($arguments, $environment);
        [, $second] = self::execute($arguments, $environment);
        [, $forced] = self::execute("{$arguments} --force", $environment);

        static::assertSame(
            [true, true, true],
            [
                str_contains($first, 'purged'),
                str_contains($second, 'already deployed'),
                str_contains($forced, 'purged'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesASiteThatDoesntExist(): void
    {
        [$code, , $errors] = self::execute('p-cache/warm --site=nope');

        static::assertSame([64, true], [$code, str_contains($errors, 'no site with the handle “nope”')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function sweeps(): void
    {
        [$code, $output] = self::execute('p-cache/sweep', ['CRAFT_WEB_ROOT' => $this->webRoot]);
        Db::delete(DbSweepState::TABLE);

        static::assertSame([0, true], [$code, str_contains($output, 'Entries that went live or expired:')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function warmsAndSummarises(): void
    {
        [$code, $output] = self::execute('p-cache/warm --limit=1', ['CRAFT_WEB_ROOT' => $this->webRoot]);

        static::assertSame([0, true], [$code, str_contains($output, 'cached,')]);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->webRoot = sys_get_temp_dir() . '/p-cache-cli-' . bin2hex(random_bytes(6));
    }

    #[Override]
    protected function tearDown(): void
    {
        if (! is_dir($this->webRoot)) {
            return;
        }

        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->webRoot, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            if (! $entry instanceof SplFileInfo) {
                continue;
            }

            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($this->webRoot);
    }
}
