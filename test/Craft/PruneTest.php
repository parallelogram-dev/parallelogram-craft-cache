<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use Override;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\craft\ElementUris;
use parallelogram\cache\craft\PruneServices;
use parallelogram\cache\craft\Services;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\migrations\m261201_000000_prune_non_canonical_pages;
use parallelogram\cache\Plugin;
use parallelogram\cache\test\Trait\SavesEntriesTrait;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_map;
use function ltrim;
use function parse_url;
use function sort;

use const PHP_URL_PATH;

/**
 * Prunes pages from the real index and cache folder, looking entries up the
 * way Craft routes to them.
 *
 * @internal
 */
#[CoversClass(PruneServices::class)]
#[CoversClass(ElementUris::class)]
#[CoversClass(m261201_000000_prune_non_canonical_pages::class)]
#[Group('integration')]
#[Group('craft')]
final class PruneTest extends TestCase
{
    use SavesEntriesTrait;
    use UsesCraftAppTrait;

    private int $siteId = 0;

    private static function file(string $path, string $query): string
    {
        return '' === $query
            ? "https/example.test/{$path}/index.html"
            : "https/example.test/{$path}/index~{$query}.html";
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function doesNothingWhenThePluginIsNotLoaded(): void
    {
        $original = Plugin::getInstance();
        Plugin::setInstance(null);

        try {
            $result = (new m261201_000000_prune_non_canonical_pages())->safeUp();
        } finally {
            Plugin::setInstance($original);
        }

        static::assertTrue($result);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsAnEntryWhateverTheCaseOfTheUri(): void
    {
        $this->saveEntry('About', uri: 'about-us');
        $uris = new ElementUris();

        static::assertSame(['about-us', 'about-us', null], [
            $uris->uriFor('about-us', $this->siteId),
            $uris->uriFor('ABOUT-US', $this->siteId),
            $uris->uriFor('nowhere', $this->siteId),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function prunesOtherSpellingsAndUnwantedQueriesButKeepsTheRest(): void
    {
        $this->saveEntry('About', uri: 'about-us');
        $this->cache('about-us');
        $this->cache('About-Us');
        $this->cache('about-us/p2');
        $this->cache('ABOUT-US/p2');
        $this->cache('about-us', query: 'page=19');
        $this->cache('search');

        $pruned = PruneServices::pruner($this->plugin()->getSettings())->prune();
        sort($pruned);

        static::assertSame(
            [
                [
                    'https://example.test/ABOUT-US/p2',
                    'https://example.test/About-Us',
                    'https://example.test/about-us?page=19',
                ],
                ['about-us', 'about-us/p2', 'search'],
                [false, false, false],
            ],
            [
                $pruned,
                $this->cachedPaths(),
                [
                    $this->hasFile('ABOUT-US/p2'),
                    $this->hasFile('About-Us'),
                    $this->hasFile('about-us', query: 'page=19'),
                ],
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function prunesPagesOnceWhenUpdating(): void
    {
        $this->saveEntry('About', uri: 'about-us');
        $this->cache('ABOUT-US');
        $this->cache('about-us');

        $migration = new m261201_000000_prune_non_canonical_pages();
        $this->expectOutputString("    > Pruned 1 cached page(s) that are no longer stored.\n");

        static::assertSame([true, ['about-us']], [$migration->safeUp(), $this->cachedPaths()]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function saysThereIsNothingToRestore(): void
    {
        $this->expectOutputRegex('/nothing to restore/');

        static::assertTrue((new m261201_000000_prune_non_canonical_pages())->safeDown());
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->siteId = (int) Craft::$app->getSites()->getPrimarySite()->id;
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }

    /**
     * @throws Throwable
     */
    private function cache(string $path, string $query = ''): void
    {
        $settings = $this->plugin()->getSettings();
        $url      = '' === $query ? "https://example.test/{$path}" : "https://example.test/{$path}?{$query}";

        Services::files($settings)->write(self::file($path, $query), contents: '<p>Page</p>');
        (new DbPageIndex())->record(new CachedPage(self::file($path, $query), $url, $this->siteId), ['element::1']);
    }

    /**
     * @return list<string>
     */
    private function cachedPaths(): array
    {
        $paths = array_map(
            static fn(CachedPage $page): string => (string) parse_url($page->url, PHP_URL_PATH),
            (new DbPageIndex())->forSite($this->siteId),
        );
        $paths = array_map(static fn(string $path): string => ltrim($path, characters: '/'), $paths);
        sort($paths);

        return $paths;
    }

    /**
     * @throws Throwable
     */
    private function hasFile(string $path, string $query = ''): bool
    {
        return null !== Services::files($this->plugin()->getSettings())->read(self::file($path, $query));
    }
}
