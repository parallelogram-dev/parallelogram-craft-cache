<?php

declare(strict_types=1);

namespace parallelogram\cache;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\errors\SiteNotFoundException;
use craft\events\PluginEvent;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\services\Plugins;
use craft\services\Utilities;
use craft\web\Request;
use craft\web\Response as WebResponse;
use craft\web\UrlManager;
use craft\web\View;
use InvalidArgumentException;
use Override;
use parallelogram\cache\capture\CacheHeader;
use parallelogram\cache\craft\BypassCookie;
use parallelogram\cache\craft\ConfigOverrides;
use parallelogram\cache\craft\ConsoleBaseUrl;
use parallelogram\cache\craft\DynamicServices;
use parallelogram\cache\craft\EdgePurges;
use parallelogram\cache\craft\EdgeResponses;
use parallelogram\cache\craft\EdgeServices;
use parallelogram\cache\craft\PageRequests;
use parallelogram\cache\craft\PageScript;
use parallelogram\cache\craft\Purges;
use parallelogram\cache\craft\Refreshes;
use parallelogram\cache\craft\RelationTags;
use parallelogram\cache\craft\RequestReader;
use parallelogram\cache\craft\Services;
use parallelogram\cache\dynamic\FragmentRegistry;
use parallelogram\cache\events\PagesPurgedEvent;
use parallelogram\cache\events\RegisterFragmentsEvent;
use parallelogram\cache\models\Settings;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\store\StorageException;
use parallelogram\cache\twig\PCacheExtension;
use parallelogram\cache\twig\PCacheVariable;
use parallelogram\cache\utilities\CacheUtility;
use parallelogram\craftkit\craft\cp\CpUi;
use parallelogram\craftkit\craft\InvalidationEvents;
use Random\RandomException;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Event;
use yii\base\Exception;
use yii\base\InvalidConfigException;
use yii\web\Response;
use yii\web\User;

use function assert;

/**
 * Parallelogram Cache: whole pages stored as static HTML that nginx serves
 * without PHP, and deleted as soon as anything they used changes.
 *
 * @api
 *
 * @method Settings getSettings()
 */
final class Plugin extends BasePlugin
{
    /**
     * Fired with a {@see PagesPurgedEvent} after cached pages were deleted.
     */
    public const string EVENT_AFTER_PURGE = 'afterPurge';

    /**
     * Fired with a {@see RegisterFragmentsEvent} when the dynamic endpoint
     * needs the fragments it can fill.
     */
    public const string EVENT_REGISTER_FRAGMENTS = 'registerFragments';

    public bool $hasCpSettings = true;

    public string $schemaVersion = '0.1.5';

    private ?string $servedPage = null;

    private static function view(): View
    {
        $view = Craft::$app->getView();
        assert($view instanceof View, description: "Craft's view is always its web view, in console requests too.");

        return $view;
    }

    /**
     * Turning caching off deletes everything that was cached.
     *
     * @throws StorageException
     */
    #[Override]
    public function afterSaveSettings(): void
    {
        parent::afterSaveSettings();

        if (! $this->getSettings()->enabled) {
            Services::purger($this->getSettings())->discard();
        }
    }

    /**
     * The fragments modules and plugins registered for the dynamic endpoint.
     *
     * @throws InvalidArgumentException When a registered name breaks the rules.
     */
    public function fragments(): FragmentRegistry
    {
        $event = new RegisterFragmentsEvent();
        $this->trigger(self::EVENT_REGISTER_FRAGMENTS, $event);

        return FragmentRegistry::of($event->fragments);
    }

    /**
     * Answers or captures a request, if it's a cacheable page: when a current
     * file exists for it, the app's catch-all route sends that file instead
     * of rendering; otherwise the rendered response is stored once it's
     * prepared. A visitor whose bypass cookie skips the cache is told so in
     * the `X-P-Cache` header. With Cloudflare edge caching on, each site
     * response then gets its edge headers ({@see EdgeResponses}).
     *
     * @return string|null The cached HTML that will be sent, if any.
     *
     * @throws InvalidConfigException When the request's path can't be read.
     * @throws SiteNotFoundException When there's no current site.
     * @throws Exception When project config can't be read for the build stamp.
     */
    public function handle(mixed $request): ?string
    {
        $settings = $this->getSettings();

        if (! $settings->enabled || ! $request instanceof Request || $request->getIsConsoleRequest()) {
            return null;
        }

        if (RequestReader::kind($request, $settings->bypassCookie)->isBypassed()) {
            $response = Craft::$app->getResponse();
            assert($response instanceof WebResponse, description: 'Only web requests reach this point.');
            $response->getHeaders()->set(CacheHeader::NAME, value: CacheHeader::BYPASS);
        }

        $capture = Services::capture($settings);
        $site    = Craft::$app->getSites()->getCurrentSite();
        $html    = (new PageRequests(
            Services::planner($settings),
            Services::files($settings),
            Services::stamp($settings),
            $capture,
            $settings->bypassCookie,
        ))->start($request, $site);

        if (null === $html) {
            PageScript::listen($request);
        }

        if ($capture->isCapturing()) {
            Craft::$app->getResponse()->on(
                Response::EVENT_AFTER_PREPARE,
                /** @throws StorageException|RandomException|InvalidConfigException */
                static function (Event $event) use ($capture, $request): void {
                    $response = $event->sender;

                    if (! $response instanceof Response) {
                        return;
                    }

                    if (! RequestReader::isCanonical($request)) {
                        $capture->abandon();

                        return;
                    }

                    $capture->finish($response);
                },
            );
        }

        $edge = EdgeServices::responses($settings, $capture, $request, $site, $html);

        if (null !== $edge) {
            Craft::$app->getResponse()->on(
                Response::EVENT_AFTER_PREPARE,
                static function (Event $event) use ($edge): void {
                    if ($event->sender instanceof Response) {
                        $edge->prepare($event->sender);
                    }
                },
            );
        }

        if (null !== $html) {
            $this->servedPage     = $html;
            Craft::$app->catchAll = ['p-cache/pages/serve'];
        }

        return $html;
    }

    #[Override]
    public function init(): void
    {
        parent::init();

        if ($this->getSettings()->enabled) {
            RelationTags::register();
        }

        CpUi::register($this);

        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            Craft::$app->onInit(
                /** @throws Exception|SiteNotFoundException */
                fn(): ?string => ConsoleBaseUrl::fromSettings($this->getSettings()->warmBaseUrl),
            );
        }

        InvalidationEvents::listen(
            (new Purges(
                fn(): Purger => Services::purger($this->getSettings()),
                /**
                 * @param list<string> $urls
                 * @param list<string> $tags
                 */
                function (array $urls, array $tags): void {
                    $this->trigger(self::EVENT_AFTER_PURGE, new PagesPurgedEvent(['urls' => $urls, 'tags' => $tags]));
                },
            ))->purge(...),
        );
        Event::on(self::class, self::EVENT_AFTER_PURGE, Refreshes::afterPurge(...));
        Event::on(self::class, self::EVENT_AFTER_PURGE, EdgePurges::afterPurge(...));
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_SITE_URL_RULES,
            static function (RegisterUrlRulesEvent $event): void {
                $event->rules[DynamicServices::ROUTE] = 'p-cache/dynamic/index';
            },
        );
        self::view()
            ->registerTwigExtension(new PCacheExtension(new PCacheVariable(
                DynamicServices::markup(...),
                DynamicServices::csrfParam(...),
            )));
        Event::on(
            Utilities::class,
            Utilities::EVENT_REGISTER_UTILITIES,
            static function (
                RegisterComponentTypesEvent $event,
            ): void {
                $event->types[] = CacheUtility::class;
            },
        );
        Event::on(
            Plugins::class,
            Plugins::EVENT_AFTER_DISABLE_PLUGIN,
            [$this, 'purgeEverythingFor'],
        );
        Event::on(
            Plugins::class,
            Plugins::EVENT_BEFORE_UNINSTALL_PLUGIN,
            [$this, 'purgeEverythingFor'],
        );

        $cookie = new BypassCookie(
            $this->getSettings()->bypassCookie,
            static fn(): ?WebResponse => BypassCookie::webResponse(Craft::$app->getResponse()),
            static fn(): bool => BypassCookie::isSecure(Craft::$app->getRequest()),
        );
        Event::on(User::class, User::EVENT_AFTER_LOGIN, $cookie->set(...));
        Event::on(User::class, User::EVENT_AFTER_LOGOUT, $cookie->remove(...));
        Craft::$app->onInit(static function () use ($cookie): void {
            $cookie->restore(Craft::$app->getRequest(), static fn(): bool => ! Craft::$app->getUser()->getIsGuest());
        });

        Craft::$app->onInit(
            /** @throws InvalidConfigException|SiteNotFoundException|Exception */
            fn(): ?string => $this->handle(Craft::$app->getRequest()),
        );
    }

    /**
     * Disabling or uninstalling the plugin deletes everything it cached.
     *
     * @throws StorageException
     */
    public function purgeEverythingFor(PluginEvent $event): void
    {
        if ($event->plugin === $this) {
            Services::purger($this->getSettings())->discard();
        }
    }

    /**
     * Hands over the cached page found for this request, once.
     */
    public function takeServedPage(): ?string
    {
        $html             = $this->servedPage;
        $this->servedPage = null;

        return $html;
    }

    #[Override]
    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }

    /**
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError When the settings template is broken.
     */
    #[Override]
    protected function settingsHtml(): ?string
    {
        return self::view()
            ->renderTemplate('p-cache/_settings', [
                'settings'   => $this->getSettings(),
                'overrides'  => ConfigOverrides::names(),
                'configFile' => ConfigOverrides::FILE,
                'sites'      => Craft::$app->getSites()->getAllSites(),
            ]);
    }
}
