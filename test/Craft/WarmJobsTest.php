<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\db\Query;
use craft\db\Table;
use craft\queue\QueueInterface;
use Override;
use parallelogram\cache\craft\DbPendingUrls;
use parallelogram\cache\craft\DbSweepState;
use parallelogram\cache\craft\Refreshes;
use parallelogram\cache\craft\UrlBatch;
use parallelogram\cache\craft\WarmServices;
use parallelogram\cache\jobs\RefreshJob;
use parallelogram\cache\jobs\WarmJob;
use parallelogram\cache\test\Trait\RendersPagesTrait;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use parallelogram\craftkit\craft\UrlProviders;
use parallelogram\craftkit\testing\StaticUrlProvider;
use parallelogram\craftkit\urls\SiteUrl;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;

use function is_file;
use function mb_strlen;
use function str_ends_with;
use function str_repeat;
use function str_starts_with;

/**
 * Runs the warming jobs, rendering the sandbox's home page through the real
 * render script in another process.
 *
 * @internal
 */
#[CoversClass(RefreshJob::class)]
#[CoversClass(WarmJob::class)]
#[CoversClass(UrlBatch::class)]
#[CoversClass(WarmServices::class)]
#[Group('integration')]
#[Group('craft')]
#[Group('slow')]
final class WarmJobsTest extends TestCase
{
    use RendersPagesTrait;
    use UsesCraftAppTrait;

    private const string HOME = 'http://localhost/';

    private static function queued(string $description): int
    {
        return (int) (new Query())->from(Table::QUEUE)
            ->where(['description' => $description])
            ->count();
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function describesItself(): void
    {
        static::assertSame(
            ['Refreshing cached pages', 'Warming cached pages'],
            [(new RefreshJob())->getDescription(), (new WarmJob(['urls' => []]))->getDescription()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function ignoresAnItemThatIsntAUrl(): void
    {
        WarmJob::warmOne(42);

        static::assertFalse(is_file($this->homeFile()));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function recordsWhenWarmingFinished(): void
    {
        (new WarmJob(['urls' => []]))->execute($this->createStub(QueueInterface::class));

        static::assertNotNull((new DbSweepState())->get(WarmJob::LAST_RUN));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refreshesTheOldestWaitingPagesAndQueuesTheRest(): void
    {
        $pending = new DbPendingUrls();
        $pending->add([self::HOME, '/not-absolute']);
        Craft::$app->getCache()?->set(Refreshes::FLAG, value: true);

        (new RefreshJob(['batchSize' => 1]))->execute($this->createStub(QueueInterface::class));

        static::assertSame([true, 1, 1, false], [
            is_file($this->homeFile()),
            $pending->count(),
            self::queued('Refreshing cached pages'),
            Craft::$app->getCache()?->exists(Refreshes::FLAG),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function shortensALongAddressToFitTheProgressLabel(): void
    {
        $url = '/not-absolute/' . str_repeat('a', times: 300);
        (new DbPendingUrls())->add([$url]);
        $queue = $this->createMock(QueueInterface::class);
        $queue->expects(static::once())
            ->method('setProgress')
            ->with(100, static::callback(
                static fn(string $label): bool => (
                    255 === mb_strlen($label)
                    && str_starts_with($label, '/not-absolute/aaa')
                    && str_ends_with($label, '…')
                ),
            ));

        (new RefreshJob())->execute($queue);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function stopsRefreshingOnceNothingIsWaiting(): void
    {
        (new DbPendingUrls())->add(['/not-absolute']);

        (new RefreshJob())->execute($this->createStub(QueueInterface::class));

        static::assertSame(0, self::queued('Refreshing cached pages'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function warmsTheUrlsProvidersList(): void
    {
        UrlProviders::register(new StaticUrlProvider([
            (int) Craft::$app->getSites()->getPrimarySite()->id => [new SiteUrl(self::HOME), new SiteUrl('/relative')],
        ]));

        (new WarmJob())->execute($this->createStub(QueueInterface::class));

        static::assertTrue(is_file($this->homeFile()));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        self::prepareWebRoot($this->webRoot);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Event::off(UrlProviders::class, UrlProviders::EVENT_REGISTER);
        $this->tearDownCraft();
        self::forgetRenderedPages();
    }

    private function homeFile(): string
    {
        return "{$this->webRoot}/cache/p-cache/http/localhost/index.html";
    }
}
