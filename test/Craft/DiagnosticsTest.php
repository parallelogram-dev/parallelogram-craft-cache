<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\db\Table;
use craft\helpers\Db;
use DateTimeImmutable;
use Override;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\craft\DbPendingUrls;
use parallelogram\cache\craft\DbSweepState;
use parallelogram\cache\craft\Diagnostics;
use parallelogram\cache\craft\DiagnosticsQueries;
use parallelogram\cache\craft\Services;
use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\ProbeResponse;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\test\TestAsset\Fake\RecordingEdgeApi;
use parallelogram\cache\test\TestAsset\Fake\ScriptedProbe;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Exception;

/**
 * Every check run against the test install, with a scripted HTTP probe in
 * place of real requests.
 *
 * @internal
 */
#[CoversClass(Diagnostics::class)]
#[CoversClass(DiagnosticsQueries::class)]
#[Group('integration')]
#[Group('craft')]
final class DiagnosticsTest extends TestCase
{
    use UsesCraftAppTrait;

    private int $siteId = 0;

    /**
     * @param list<Check> $checks
     */
    private static function find(array $checks, string $title): Check
    {
        foreach ($checks as $check) {
            if ($check->title === $title) {
                return $check;
            }
        }

        static::fail("No {$title} check.");
    }

    /**
     * @param list<Check> $checks
     *
     * @return array<string, string>
     */
    private static function statuses(array $checks): array
    {
        $statuses = [];

        foreach ($checks as $check) {
            $statuses[$check->title] = $check->status->value;
        }

        return $statuses;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function countsPagesForSitesThatWereDeletedToo(): void
    {
        $siteId = $this->trashedSite();
        $this->cache('gone', siteId: $siteId, tags: []);

        static::assertSame(["Site {$siteId}" => 1], DiagnosticsQueries::pagesPerSite());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function expectsPhpToServeCachedPagesWithEdgeCaching(): void
    {
        $this->plugin()->setSettings(['edgeCaching' => true]);
        Services::index()->record(
            new CachedPage('https/a/news/index.html', 'https://a/news', $this->siteId),
            [
                'element::1',
            ],
        );
        $probe = new ScriptedProbe(
            new ProbeResponse(200, 'hit (php)', hasStamp: true),
            new ProbeResponse(200, 'bypass', hasStamp: false),
        );

        static::assertSame(
            CheckStatus::Ok,
            self::find($this->diagnostics($probe, new RecordingEdgeApi())->checks(), title: 'Serving')->status,
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesTheIncludeCheckOutWhileEdgeCachingIsOn(): void
    {
        $this->plugin()->setSettings(['edgeCaching' => true]);

        static::assertArrayNotHasKey(
            'nginx include',
            self::statuses($this->diagnostics(new ScriptedProbe(), new RecordingEdgeApi(), includeFlag: '')->checks()),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsAnUnwritableFolderAndCachingTurnedOff(): void
    {
        Craft::setAlias('@webroot', path: '/p-cache-missing-root');
        $unwritable = self::find($this->diagnostics(new ScriptedProbe())->checks(), title: 'Cache folder')->status;
        $this->plugin()->setSettings(['enabled' => false]);

        static::assertSame(
            [CheckStatus::Error, CheckStatus::Info],
            [$unwritable, self::find($this->diagnostics(new ScriptedProbe())->checks(), title: 'Cache folder')->status],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsAQuietSiteWithNothingCached(): void
    {
        $probe = new ScriptedProbe();

        static::assertSame(
            [
                [
                    'Cache folder'               => 'ok',
                    'Build stamp'                => 'warning',
                    'Cached pages'               => 'info',
                    'Sweep'                      => 'warning',
                    'Re-warming'                 => 'ok',
                    'Pages without element tags' => 'ok',
                    'Serving'                    => 'info',
                    'nginx include'              => 'info',
                    'Cloudflare'                 => 'info',
                ],
                [],
            ],
            [self::statuses($this->diagnostics($probe)->checks()), $probe->urls],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsOnACachedSite(): void
    {
        $this->cache('news', siteId: $this->siteId, tags: ['element::1']);
        $this->cache('feed', siteId: $this->siteId, tags: ['p::site:1']);
        Services::index()->record(
            new CachedPage('https/a/lost/index.html', 'https://a/lost', $this->siteId),
            ['element::2'],
        );
        Services::files($this->plugin()->getSettings())->write('https/a/old/index.html', contents: 'old build');
        Services::index()->record(
            new CachedPage('https/a/old/index.html', 'https://a/old', $this->siteId),
            ['element::3'],
        );
        Db::insert(DbPendingUrls::TABLE, [
            'urlHash'     => 'x',
            'url'         => 'https://a/news',
            'dateCreated' => '2020-01-01 00:00:00',
        ]);
        Craft::$app->getDb()
            ->createCommand()
            ->update(DbPageIndex::PAGES, ['dateCreated' => '2020-01-01 00:00:00'], ['url' => 'https://a/feed'])
            ->execute();
        $probe  = new ScriptedProbe(new ProbeResponse(200, 'hit (nginx)', hasStamp: true), null);
        $checks = $this->diagnostics($probe)->checks();

        static::assertSame(
            [
                [
                    'Cache folder'               => 'ok',
                    'Build stamp'                => 'error',
                    'Cached pages'               => 'warning',
                    'Sweep'                      => 'warning',
                    'Re-warming'                 => 'warning',
                    'Pages without element tags' => 'warning',
                    'Serving'                    => 'ok',
                    'nginx include'              => 'info',
                    'Cloudflare'                 => 'info',
                ],
                ['https://a/feed'],
                ['https://a/old', 'https://a/old'],
            ],
            [self::statuses($checks), self::find($checks, title: 'Pages without element tags')->details, $probe->urls],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsWhetherCloudflareCanBeReached(): void
    {
        $this->plugin()->setSettings(['edgeCaching' => true]);

        static::assertSame(
            [CheckStatus::Ok, CheckStatus::Error, CheckStatus::Error],
            [
                self::find(
                    $this->diagnostics(new ScriptedProbe(), new RecordingEdgeApi())->checks(),
                    title: 'Cloudflare',
                )
                    ->status,
                self::find(
                    $this->diagnostics(new ScriptedProbe(), new RecordingEdgeApi('Invalid token'))->checks(),
                    title: 'Cloudflare',
                )->status,
                self::find($this->diagnostics(new ScriptedProbe())->checks(), title: 'Cloudflare')->status,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function seesTheIncludeFromWhatNginxPassedWithoutAnyRequest(): void
    {
        $probe = new ScriptedProbe();

        static::assertSame(
            [CheckStatus::Ok, []],
            [
                self::find($this->diagnostics($probe, includeFlag: '1')->checks(), title: 'nginx include')->status,
                $probe->urls,
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        Services::index()->clear();
        Db::delete(DbPendingUrls::TABLE);
        Db::delete(DbSweepState::TABLE);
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
     * @param list<string> $tags
     *
     * @throws Throwable
     */
    private function cache(string $name, int $siteId, array $tags): void
    {
        $path  = "https/a/{$name}/index.html";
        $stamp = Services::stamp($this->plugin()->getSettings());
        Services::files($this->plugin()->getSettings())->write($path, contents: "<p>{$name}</p>{$stamp->mark()}");
        Services::index()->record(new CachedPage($path, "https://a/{$name}", $siteId), $tags);
    }

    /**
     * @throws Exception
     */
    private function diagnostics(
        ScriptedProbe $probe,
        ?RecordingEdgeApi $edge = null,
        ?string $includeFlag = null,
    ): Diagnostics {
        return new Diagnostics(
            $this->plugin()->getSettings(),
            $probe,
            new DateTimeImmutable(),
            $edge,
            $includeFlag,
        );
    }

    /**
     * A site row that's in the trash, which Craft no longer finds by ID.
     *
     * @throws Throwable
     */
    private function trashedSite(): int
    {
        $primary = Craft::$app->getSites()->getPrimarySite();
        Db::insert(Table::SITES, [
            'groupId'     => $primary->groupId,
            'primary'     => false,
            'enabled'     => true,
            'name'        => 'Gone',
            'handle'      => "gone{$this->siteId}",
            'language'    => 'en',
            'hasUrls'     => false,
            'sortOrder'   => 99,
            'dateDeleted' => Db::prepareDateForDb(new DateTimeImmutable()),
        ]);

        return (int) Craft::$app->getDb()->getLastInsertID();
    }
}
