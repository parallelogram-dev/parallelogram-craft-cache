<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use Override;
use parallelogram\cache\craft\WarmUrls;
use parallelogram\cache\test\Trait\SavesEntriesTrait;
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

use function count;
use function str_ends_with;

/**
 * @internal
 */
#[CoversClass(WarmUrls::class)]
#[Group('integration')]
#[Group('craft')]
final class WarmUrlsTest extends TestCase
{
    use SavesEntriesTrait;
    use UsesCraftAppTrait;

    private int $siteId = 0;

    /**
     * @throws Throwable
     */
    #[Test]
    public function fallsBackToLiveEntriesWithUrlsWithoutAProvider(): void
    {
        $this->saveEntry('About', uri: 'about');
        $this->saveEntry('Hidden', uri: null);

        $urls = WarmUrls::collect($this->siteId);

        static::assertSame([1, true], [count($urls), str_ends_with($urls[0] ?? '', '/about')]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function findsNothingForASiteThatDoesntExist(): void
    {
        $this->provide(['https://a.test/']);

        static::assertSame([], WarmUrls::collect(999_999));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function listsEachProvidedUrlOnceForEverySite(): void
    {
        $this->provide(['https://a.test/', 'https://a.test/about']);
        $this->provide(['https://a.test/about', 'https://a.test/news']);

        static::assertSame(
            ['https://a.test/', 'https://a.test/about', 'https://a.test/news'],
            WarmUrls::collect(siteId: null),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function stopsAtTheLimit(): void
    {
        $this->provide(['https://a.test/', 'https://a.test/about', 'https://a.test/news']);

        static::assertSame(['https://a.test/', 'https://a.test/about'], WarmUrls::collect($this->siteId, limit: 2));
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
        Event::off(UrlProviders::class, UrlProviders::EVENT_REGISTER);
        $this->tearDownCraft();
    }

    /**
     * @param list<string> $urls
     */
    private function provide(array $urls): void
    {
        $siteUrls = [];

        foreach ($urls as $url) {
            $siteUrls[] = new SiteUrl($url);
        }

        UrlProviders::register(new StaticUrlProvider([$this->siteId => $siteUrls]));
    }
}
