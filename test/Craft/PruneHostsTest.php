<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\helpers\Db;
use Override;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\craft\DbPendingPurges;
use parallelogram\cache\craft\HostServices;
use parallelogram\cache\craft\Services;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\migrations\m261222_000000_prune_foreign_host_pages;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_map;
use function preg_replace;

/**
 * Removes pages and waiting purges stored under a host the site doesn't own,
 * from the real index, cache folder and waiting list.
 *
 * @internal
 */
#[CoversClass(HostServices::class)]
#[CoversClass(m261222_000000_prune_foreign_host_pages::class)]
#[Group('integration')]
#[Group('craft')]
final class PruneHostsTest extends TestCase
{
    use UsesCraftAppTrait;

    private string $baseUrl = '';

    private string $webAlias = '';

    private int $siteId = 0;

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesEverythingWhenTheSitesBaseUrlTakesItsHostFromTheRequest(): void
    {
        Craft::$app->getSites()->getPrimarySite()->setBaseUrl('@web');
        Craft::setAlias('@web', null);
        $this->plugin()->setSettings(['allowedHosts' => []]);
        $this->cache('https://rt.cindy.cat/swimmers');
        (new DbPendingPurges())->add(new EdgePurge([], ['https://rt.cindy.cat/swimmers']));

        $this->expectOutputString(
            "    > Removed 0 cached page(s) and 0 waiting purge(s) for hosts the site doesn't own.\n",
        );

        static::assertSame([true, ['https://rt.cindy.cat/swimmers'], ['https://rt.cindy.cat/swimmers']], [
            (new m261222_000000_prune_foreign_host_pages())->safeUp(),
            $this->cachedUrls(),
            (new DbPendingPurges())->peek(10)->urls,
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function prunesPagesOfOtherHostsAndKeepsTheSitesOwn(): void
    {
        $this->cache('https://localhost/news');
        $this->cache('https://rt.cindy.cat/swimmers');
        $this->cache('https://localhost./');

        $pruned = HostServices::pruner($this->plugin()->getSettings())->prune();

        static::assertSame(
            [['https://rt.cindy.cat/swimmers', 'https://localhost./'], ['https://localhost/news']],
            [$pruned, $this->cachedUrls()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function removesPagesAndWaitingPurgesOfOtherHostsWhenUpdating(): void
    {
        $this->plugin()->setSettings(['allowedHosts' => []]);
        $this->cache('https://localhost/news');
        $this->cache('https://rt.cindy.cat/swimmers');
        (new DbPendingPurges())->add(
            new EdgePurge(['pc-a'], [
                'https://localhost/news',
                'https://rt.cindy.cat/swimmers',
            ]),
        );

        $this->expectOutputRegex(
            "/Removed 1 cached page\\(s\\) and 1 waiting purge\\(s\\) for hosts the site doesn't own\\./",
        );

        static::assertSame([true, ['https://localhost/news'], ['https://localhost/news'], ['pc-a']], [
            (new m261222_000000_prune_foreign_host_pages())->safeUp(),
            $this->cachedUrls(),
            (new DbPendingPurges())->peek(10)->urls,
            (new DbPendingPurges())->peek(10)->tags,
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function saysThereIsNothingToRestore(): void
    {
        $this->expectOutputRegex('/nothing to restore/');

        static::assertTrue((new m261222_000000_prune_foreign_host_pages())->safeDown());
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->plugin()->setSettings(['allowedHosts' => []]);
        Db::delete(DbPendingPurges::TABLE);
        $site           = Craft::$app->getSites()->getPrimarySite();
        $this->baseUrl  = (string) $site->getBaseUrl(parse: false);
        $this->siteId   = (int) $site->id;
        $this->webAlias = (string) Craft::getAlias('@web', throwException: false);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Craft::$app->getSites()->getPrimarySite()->setBaseUrl($this->baseUrl);
        Craft::setAlias('@web', $this->webAlias);
        $this->tearDownCraft();
    }

    /**
     * @throws Throwable
     */
    private function cache(string $url): void
    {
        $path = 'https/' . preg_replace('~^https?://~', replacement: '', subject: $url) . '/index.html';

        Services::files($this->plugin()->getSettings())->write($path, contents: '<p>Page</p>');
        (new DbPageIndex())->record(new CachedPage($path, $url, $this->siteId), ['element::1']);
    }

    /**
     * @return list<string>
     */
    private function cachedUrls(): array
    {
        return array_map(
            static fn(CachedPage $page): string => $page->url,
            (new DbPageIndex())->forSite($this->siteId),
        );
    }
}
