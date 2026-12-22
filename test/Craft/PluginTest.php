<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\base\PluginInterface;
use craft\controllers\PluginsController;
use craft\events\PluginEvent;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\helpers\App;
use craft\services\Plugins;
use craft\services\Utilities;
use craft\web\Response;
use craft\web\TemplateResponseBehavior;
use craft\web\UrlManager;
use craft\web\View;
use Override;
use parallelogram\cache\craft\DbPageIndex;
use parallelogram\cache\craft\Services;
use parallelogram\cache\dynamic\Fragment;
use parallelogram\cache\events\PagesPurgedEvent;
use parallelogram\cache\events\RegisterFragmentsEvent;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\Plugin;
use parallelogram\cache\support\Row;
use parallelogram\cache\test\Trait\RendersPagesTrait;
use parallelogram\cache\test\Trait\StubsRequestsTrait;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use parallelogram\cache\utilities\CacheUtility;
use parallelogram\craftkit\craft\CraftInvalidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;
use yii\web\User;

use function is_dir;
use function is_string;
use function rtrim;
use function str_contains;

/**
 * @internal
 */
#[CoversClass(Plugin::class)]
#[CoversClass(PagesPurgedEvent::class)]
#[Group('integration')]
#[Group('craft')]
final class PluginTest extends TestCase
{
    use StubsRequestsTrait;
    use RendersPagesTrait;
    use UsesCraftAppTrait;

    /**
     * @var list<list<string>>
     */
    private array $purged = [];

    /**
     * @param list<string> $tags
     */
    private static function invalidate(array $tags): void
    {
        $cache = Craft::$app->getCache();
        static::assertNotNull($cache);

        (new CraftInvalidator($cache))->invalidate($tags);
    }

    private static function webResponse(mixed $response): Response
    {
        static::assertInstanceOf(Response::class, $response);

        return $response;
    }

    #[Test]
    public function addsItsUtilities(): void
    {
        $event = new RegisterComponentTypesEvent(['types' => []]);

        Event::trigger(Utilities::class, Utilities::EVENT_REGISTER_UTILITIES, $event);

        static::assertContains(CacheUtility::class, $event->types);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsTheDynamicEndpointToEverySitesRoutes(): void
    {
        $event = new RegisterUrlRulesEvent();
        Event::trigger(UrlManager::class, UrlManager::EVENT_REGISTER_SITE_URL_RULES, $event);

        static::assertSame('p-cache/dynamic/index', $event->rules['p-cache/dynamic'] ?? null);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function announcesNothingWhenNoPageCarriedTheTags(): void
    {
        self::invalidate(['p::nav:nothing']);

        static::assertSame([], $this->purged);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function collectsTheFragmentsModulesRegister(): void
    {
        $count   = Fragment::value(static fn(): int => 1);
        $handler = static function (RegisterFragmentsEvent $event) use ($count): void {
            $event->fragments['count'] = $count;
        };
        Event::on(Plugin::class, Plugin::EVENT_REGISTER_FRAGMENTS, $handler);

        $fragment = $this->plugin()->fragments()->get('count');
        Event::off(Plugin::class, Plugin::EVENT_REGISTER_FRAGMENTS, $handler);

        static::assertSame($count, $fragment);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesEverythingWhenCachingIsTurnedOff(): void
    {
        $this->cachePage('https/example.test/news/index.html', ['element::1']);
        $this->plugin()->setSettings(['enabled' => false]);
        $this->plugin()->afterSaveSettings();

        static::assertSame([false, []], [is_dir($this->folder()), (new DbPageIndex())->all()]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function deletesEverythingWhenThePluginIsDisabledOrUninstalled(): void
    {
        $this->cachePage('https/example.test/news/index.html', ['element::1']);
        Event::trigger(Plugins::class, Plugins::EVENT_AFTER_DISABLE_PLUGIN, new PluginEvent([
            'plugin' => $this->plugin(),
        ]));
        $afterDisable = is_dir($this->folder());
        $this->cachePage('https/example.test/news/index.html', ['element::1']);
        Event::trigger(Plugins::class, Plugins::EVENT_BEFORE_UNINSTALL_PLUGIN, new PluginEvent([
            'plugin' => $this->plugin(),
        ]));

        static::assertSame([false, false], [$afterDisable, is_dir($this->folder())]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function handsOverTheServedPageOnlyOnce(): void
    {
        $this->cachePage('https/example.test/news/index.html', ['element::1']);
        $this->plugin()->handle(self::stubRequest());

        static::assertSame([true, null], [
            null !== $this->plugin()->takeServedPage(),
            $this->plugin()->takeServedPage(),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function ignoresAPrepareEventFromSomethingOtherThanAResponse(): void
    {
        $this->plugin()->handle(self::stubRequest('about'));
        $response = self::webResponse(Craft::$app->getResponse());
        $response->trigger(Response::EVENT_AFTER_PREPARE, new Event(['sender' => Craft::$app->getView()]));

        static::assertNull(Services::files($this->plugin()->getSettings())->read(
            'https/example.test/about/index.html',
        ));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function ignoresOtherPluginsBeingDisabled(): void
    {
        $this->cachePage('https/example.test/news/index.html', ['element::1']);
        Event::trigger(Plugins::class, Plugins::EVENT_AFTER_DISABLE_PLUGIN, new PluginEvent([
            'plugin' => static::createStub(PluginInterface::class),
        ]));

        static::assertTrue(is_dir($this->folder()));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsEverythingWhenSettingsAreSavedWithCachingOn(): void
    {
        $this->cachePage('https/example.test/news/index.html', ['element::1']);
        $this->plugin()->afterSaveSettings();

        static::assertTrue(is_dir($this->folder()));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesRequestsAloneWhileCachingIsOffOrOutsideTheWeb(): void
    {
        $this->cachePage('https/example.test/news/index.html', ['element::1']);
        $consoleRequest = self::stubRequest(facts: ['flags' => ['console' => true]]);
        $first          = $this->plugin()->handle($consoleRequest);
        $second         = $this->plugin()->handle(Craft::$app->getView());
        $this->plugin()->setSettings(['enabled' => false]);

        static::assertSame([null, null, null], [$first, $second, $this->plugin()->handle(self::stubRequest())]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function marksAPageTheBypassCookieSkippedTheCacheFor(): void
    {
        $this->plugin()->handle(self::stubRequest(facts: ['fakeCookies' => self::cookies('p-cache-bypass')]));
        $marked = self::webResponse(Craft::$app->getResponse())->getHeaders()->get('X-P-Cache');
        self::webResponse(Craft::$app->getResponse())->getHeaders()->remove('X-P-Cache');
        $this->plugin()->handle(self::stubRequest());

        static::assertSame(['bypass', null], [
            $marked,
            self::webResponse(Craft::$app->getResponse())->getHeaders()->get('X-P-Cache'),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesPagesWhenTheirTagsAreInvalidated(): void
    {
        $this->cachePage('https/example.test/news/index.html', ['p::nav:main']);
        $this->cachePage('https/example.test/about/index.html', ['p::nav:footer']);

        self::invalidate(['p::nav:main']);

        static::assertSame(
            [[['https://example.test/https/example.test/news/index.html']], false],
            [
                $this->purged,
                null !== Services::files($this->plugin()->getSettings())->read('https/example.test/news/index.html'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersItsSettings(): void
    {
        self::prepareWebRoot($this->webRoot);
        $view = Craft::$app->getView();
        static::assertInstanceOf(View::class, $view);
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);
        /** @mago-expect analysis:invalid-property-assignment-value Craft's app is typed as either app; this is the web one. */
        Craft::$app->controller = new PluginsController('plugins', Craft::$app);

        $behavior = self::webResponse($this->plugin()->getSettingsResponse())
            ->getBehavior(TemplateResponseBehavior::NAME);
        static::assertInstanceOf(TemplateResponseBehavior::class, $behavior);

        $html = Row::string($behavior->variables, key: 'settingsHtml');

        static::assertSame(
            [true, true, true],
            [
                str_contains($html, 'cacheFolder'),
                str_contains($html, 'includedUris][form]'),
                str_contains($html, 'data-p-cache-test'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersWithoutCapturingWhenThePageIsntCacheable(): void
    {
        static::assertSame(
            [null, null],
            [$this->plugin()->handle(self::stubRequest(query: ['q' => 'x'])), Craft::$app->catchAll],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function routesARequestWithACurrentCachedPageToTheServeAction(): void
    {
        $this->cachePage('https/example.test/news/index.html', ['element::1']);

        $html = $this->plugin()->handle(self::stubRequest());

        static::assertSame(
            [true, ['p-cache/pages/serve']],
            [null !== $html && str_contains($html, '<p>Page</p>'), Craft::$app->catchAll],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function sendsEdgeHeadersWithTheRenderedPageWhileEdgeCachingIsOn(): void
    {
        $this->plugin()->setSettings(['edgeCaching' => true]);
        $this->plugin()->handle(self::stubRequest('about'));
        $response = self::webResponse(Craft::$app->getResponse());
        $response->setStatusCode(200);
        $response->getHeaders()->set('Content-Type', value: 'text/html; charset=UTF-8');
        $response->content = '<p>About</p>';
        $response->trigger(Response::EVENT_AFTER_PREPARE, new Event(['sender' => Craft::$app->getView()]));
        $response->trigger(Response::EVENT_AFTER_PREPARE, new Event(['sender' => $response]));

        static::assertSame(
            ['public, max-age=0, s-maxage=300', true],
            [
                $response->getHeaders()->get('Cache-Control'),
                str_contains((string) $response->getHeaders()->get('Cache-Tag'), 'pc-site-'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function setsAndClearsTheBypassCookieOnLoginAndLogout(): void
    {
        $response = Craft::$app->getResponse();
        static::assertInstanceOf(Response::class, $response);

        Event::trigger(User::class, User::EVENT_AFTER_LOGIN);
        $set = $response->getCookies()->get('p-cache-bypass')?->value;
        Event::trigger(User::class, User::EVENT_AFTER_LOGOUT);

        static::assertSame(['1', 1], [$set, $response->getCookies()->get('p-cache-bypass')?->expire]);
    }

    /**
     * On the command line, where `@web` has no request to come from, a fresh
     * instance gives it the primary site's URL.
     *
     * @throws Throwable
     */
    #[Test]
    public function setsWebForTheCommandLine(): void
    {
        $this->setPrimaryBaseUrl('$PRIMARY_SITE_URL');
        $original = Plugin::getInstance();
        $request  = Craft::$app->getRequest();
        $web      = Craft::getAlias('@web', throwException: false);
        $expected = rtrim((string) App::parseEnv('$PRIMARY_SITE_URL'), characters: '/');

        Craft::setAlias('@web', path: null);
        $request->setIsConsoleRequest(true);

        try {
            new Plugin('p-cache', Craft::$app);
            $set = Craft::getAlias('@web', throwException: false);
        } finally {
            $request->setIsConsoleRequest(false);
            Craft::setAlias('@web', is_string($web) ? $web : null);
            Plugin::setInstance($original);
        }

        static::assertSame($expected, $set);
    }

    /**
     * A fresh instance runs init() as Craft would. The handlers it adds again
     * are harmless repeats: a second purge finds nothing left to delete, and
     * the cookie is set or cleared twice.
     *
     * @throws Throwable
     */
    #[Test]
    public function startsUp(): void
    {
        $original = Plugin::getInstance();

        try {
            $fresh = new Plugin('p-cache', Craft::$app);
        } finally {
            Plugin::setInstance($original);
        }

        static::assertSame('p-cache-bypass', $fresh->getSettings()->bypassCookie);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function storesTheRenderedPageOnceTheResponseIsPrepared(): void
    {
        $this->plugin()->handle(self::stubRequest('about'));
        $response = Craft::$app->getResponse();
        static::assertInstanceOf(Response::class, $response);
        $response->setStatusCode(200);
        $response->getHeaders()->set('Content-Type', value: 'text/html; charset=UTF-8');
        $response->content = '<p>About</p>';
        $response->trigger(Response::EVENT_AFTER_PREPARE, new Event(['sender' => $response]));

        static::assertSame(
            '<p>About</p>' . Services::stamp($this->plugin()->getSettings())->mark(),
            Services::files($this->plugin()->getSettings())->read('https/example.test/about/index.html'),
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
        $this->purged = [];
        $this->plugin()->on(Plugin::EVENT_AFTER_PURGE, function (PagesPurgedEvent $event): void {
            $this->purged[] = $event->urls;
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
     * @param list<string> $tags
     *
     * @throws Throwable
     */
    private function cachePage(string $path, array $tags): void
    {
        $settings = $this->plugin()->getSettings();
        Services::files($settings)->write($path, contents: '<p>Page</p>' . Services::stamp($settings)->mark());
        (new DbPageIndex())->record(
            new CachedPage($path, "https://example.test/{$path}", (int) Craft::$app->getSites()->getPrimarySite()->id),
            $tags,
        );
    }

    private function folder(): string
    {
        return "{$this->webRoot}/cache/p-cache";
    }
}
