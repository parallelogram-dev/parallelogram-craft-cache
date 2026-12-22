<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\errors\SiteNotFoundException;
use craft\helpers\Db;
use craft\models\Site;
use craft\web\Response;
use Override;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\craft\DbPageTags;
use parallelogram\cache\craft\DbPendingPurges;
use parallelogram\cache\craft\EdgeResponses;
use parallelogram\cache\craft\EdgeServices;
use parallelogram\cache\craft\Services;
use parallelogram\cache\edge\CloudflareApi;
use parallelogram\cache\edge\EdgePolicy;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\edge\EdgePurger;
use parallelogram\cache\edge\EdgeTags;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\models\Settings;
use parallelogram\cache\test\TestAsset\Fake\RecordingEdgeApi;
use parallelogram\cache\test\Trait\StubsRequestsTrait;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

use function array_filter;
use function count;
use function is_array;
use function is_string;
use function str_contains;

/**
 * @internal
 */
#[CoversClass(EdgeServices::class)]
#[UsesClass(CloudflareApi::class)]
#[UsesClass(DbPageTags::class)]
#[UsesClass(EdgePolicy::class)]
#[UsesClass(EdgeResponses::class)]
#[UsesClass(EdgeTags::class)]
#[Group('integration')]
#[Group('craft')]
final class EdgeServicesTest extends TestCase
{
    use StubsRequestsTrait;
    use UsesCraftAppTrait;

    private static function htmlResponse(): Response
    {
        $response = new Response();
        $response->getHeaders()->set('Content-Type', value: 'text/html');

        return $response;
    }

    /**
     * @throws SiteNotFoundException
     */
    private static function site(): Site
    {
        return Craft::$app->getSites()->getPrimarySite();
    }

    #[Test]
    public function buildsTheApiFromEnvironmentVariables(): void
    {
        $settings = new Settings(['cloudflareZoneId' => '$P_CACHE_UNSET_ZONE', 'cloudflareApiToken' => 'secret']);

        static::assertSame("Cloudflare's zone ID or API token isn't set.", EdgeServices::api($settings)->problem());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function dropsAUrlCloudflareRejectsFromTheWaitingListAndLogsIt(): void
    {
        $pending = new DbPendingPurges();
        Db::delete(DbPendingPurges::TABLE);
        $pending->add(new EdgePurge(urls: ['https://example.test/', 'https://example.test/?page=../etc/passwd']));
        $api = new RecordingEdgeApi(rejectedUrls: ['https://example.test/?page=../etc/passwd']);

        (new EdgePurger($pending, $api, dropped: EdgeServices::logDropped(...)))->run();

        $logged = array_filter(
            Craft::getLogger()->messages,
            static fn(mixed $message): bool => (
                is_array($message)
                && 'p-cache' === ($message[2] ?? null)
                && is_string($message[0] ?? null)
                && str_contains($message[0], 'dropped from the purge list: https://example.test/?page=../etc/passwd')
            ),
        );

        static::assertSame([[], [['https://example.test/']], 1], [
            $pending->peek(10)->urls,
            $api->urls,
            count($logged),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsAnUncachedPagePrivate(): void
    {
        $settings = new Settings(['edgeCaching' => true]);
        $response = self::htmlResponse();

        EdgeServices::responses(
            $settings,
            Services::capture($settings),
            self::stubRequest(),
            self::site(),
            served: null,
        )
            ?->prepare($response);

        static::assertSame('private, no-store', $response->getHeaders()->get('Cache-Control'));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function setsNoHeadersWhileEdgeCachingIsOffOrForTheControlPanel(): void
    {
        $settings = new Settings();
        $off      = EdgeServices::responses(
            $settings,
            Services::capture($settings),
            self::stubRequest(),
            self::site(),
            served: null,
        );
        $settings->edgeCaching = true;
        $cp                    = EdgeServices::responses(
            $settings,
            Services::capture($settings),
            self::stubRequest(facts: ['flags' => ['site' => false]]),
            self::site(),
            served: null,
        );

        static::assertSame([null, null, null], [$off, $cp, EdgeServices::policy(new Settings())]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function tagsTheCachedPagePhpSends(): void
    {
        $settings = new Settings(['edgeCaching' => true, 'edgeTagPrefix' => 'if']);
        (new DbPageIndex())->record(
            new CachedPage('https/example.test/news/index.html', 'https://example.test/news', (int) self::site()->id),
            ['element::4'],
        );
        $response = self::htmlResponse();

        EdgeServices::responses(
            $settings,
            Services::capture($settings),
            self::stubRequest(),
            self::site(),
            served: '<p>News</p>',
        )
            ?->prepare($response);

        static::assertSame(
            'if-all,if-site-' . (int) self::site()->id . ',' . (new EdgeTags('if'))->of('element::4'),
            $response->getHeaders()->get('Cache-Tag'),
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setPrimaryBaseUrl('https://example.test/');
        (new DbPageIndex())->clear();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
