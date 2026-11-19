<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\helpers\Db;
use DateTimeImmutable;
use Override;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\craft\DbSweepState;
use parallelogram\cache\craft\Services;
use parallelogram\cache\craft\SweepServices;
use parallelogram\cache\events\PagesPurgedEvent;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\Plugin;
use parallelogram\cache\sweep\Sweeper;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * A full sweep against the test install: an old page, a page that's still
 * fresh, and a stray file the index never listed.
 *
 * @internal
 */
#[CoversClass(SweepServices::class)]
#[Group('integration')]
#[Group('craft')]
final class SweepServicesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @var list<list<string>>
     */
    private array $announced = [];

    /**
     * @throws Throwable
     */
    #[Test]
    public function announcesNothingWhenNoPageWasTooOld(): void
    {
        $this->cache('fresh');

        $result = SweepServices::run($this->plugin(), new DateTimeImmutable());

        static::assertSame([[], []], [$result->agedUrls, $this->announced]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesOldPagesAndStrayFilesAndRecordsTheRun(): void
    {
        $this->cache('old');
        $this->cache('fresh');
        Services::files($this->plugin()->getSettings())->write('https/a/stray/index.html', contents: 'stray');
        Craft::$app->getDb()
            ->createCommand()
            ->update(DbPageIndex::PAGES, ['dateCreated' => '2020-01-01 00:00:00'], ['url' => 'https://a/old'])
            ->execute();
        $now = new DateTimeImmutable();

        $result = SweepServices::run($this->plugin(), $now);
        $files  = Services::files($this->plugin()->getSettings());

        static::assertEquals(
            [['https://a/old'], [['https://a/old']], 1, null, null, 'fresh', $now->getTimestamp()],
            [
                $result->agedUrls,
                $this->announced,
                $result->orphans?->files,
                $files->read('https/a/old/index.html'),
                $files->read('https/a/stray/index.html'),
                $files->read('https/a/fresh/index.html'),
                (new DbSweepState())->get(Sweeper::LAST_RUN)?->getTimestamp(),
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
        Db::delete(DbSweepState::TABLE);
        $this->plugin()->setSettings(['refreshPurged' => false]);
        $this->plugin()->on(Plugin::EVENT_AFTER_PURGE, function (PagesPurgedEvent $event): void {
            $this->announced[] = $event->urls;
        });
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->plugin()->off(Plugin::EVENT_AFTER_PURGE);
        $this->tearDownCraft();
    }

    /**
     * @throws Throwable
     */
    private function cache(string $name): void
    {
        $path = "https/a/{$name}/index.html";
        Services::files($this->plugin()->getSettings())->write($path, contents: $name);
        Services::index()->record(
            new CachedPage($path, "https://a/{$name}", (int) Craft::$app->getSites()->getPrimarySite()->id),
            [],
        );
    }
}
