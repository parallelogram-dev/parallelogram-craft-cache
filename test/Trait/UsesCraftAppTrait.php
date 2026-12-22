<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Trait;

use Craft;
use craft\web\Response;
use FilesystemIterator;
use parallelogram\cache\craft\EdgePurges;
use parallelogram\cache\craft\Refreshes;
use parallelogram\cache\Plugin;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;
use yii\base\Exception;
use yii\db\Transaction;

use function bin2hex;
use function getenv;
use function is_dir;
use function putenv;
use function random_bytes;
use function rmdir;
use function sys_get_temp_dir;
use function unlink;

/**
 * For tests that run inside the booted sandbox site: each test runs in a
 * database transaction that's rolled back, gets the plugin's original
 * settings back, writes cached pages into its own temporary web root, and
 * leaves the app's catch-all route, response handlers and cookies as it
 * found them.
 *
 * Call {@see setUpCraft()} from setUp() and {@see tearDownCraft()} from tearDown().
 *
 * @internal
 */
trait UsesCraftAppTrait
{
    private ?Transaction $craftTransaction = null;

    /**
     * @var array<array-key, mixed>
     */
    private array $originalSettings = [];

    private string $originalWebRoot = '';

    private string $webRoot = '';

    private string $originalBaseUrl = '';

    private string|false|null $originalWebAlias = null;

    /**
     * @var array<string, array{string|null, string|false}>
     */
    private array $originalEnv = [];

    private static function removeFolder(string $folder): void
    {
        if (! is_dir($folder)) {
            return;
        }

        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            if (! $entry instanceof SplFileInfo) {
                continue;
            }

            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($folder);
    }

    private static function restoreEnv(string $name, string|false $value): void
    {
        if (false === $value) {
            putenv($name);

            return;
        }

        putenv("{$name}={$value}");
    }

    private static function restoreServer(string $name, ?string $value): void
    {
        if (null === $value) {
            unset($_SERVER[$name]);

            return;
        }

        $_SERVER[$name] = $value;
    }

    /**
     * @throws Exception When the plugin isn't installed in the test site.
     */
    protected function plugin(): Plugin
    {
        return Plugin::getInstance() ?? throw new Exception('Parallelogram Cache is not installed in the test site.');
    }

    /**
     * Sets or, given null, removes an environment variable until tearDownCraft().
     */
    protected function setEnv(string $name, ?string $value): void
    {
        $this->originalEnv[$name] ??= [
            null === ($_SERVER[$name] ?? null) ? null : (string) $_SERVER[$name],
            getenv($name),
        ];

        if (null === $value) {
            unset($_SERVER[$name]);
            putenv($name);

            return;
        }

        $_SERVER[$name] = $value;
        putenv("{$name}={$value}");
    }

    /**
     * Gives the primary site this base URL until tearDownCraft(); `@web` is the request's own host.
     *
     * @throws Throwable
     */
    protected function setPrimaryBaseUrl(string $url): void
    {
        Craft::$app->getSites()->getPrimarySite()->setBaseUrl($url);
    }

    /**
     * @throws Throwable
     */
    protected function setUpCraft(): void
    {
        $this->craftTransaction = Craft::$app->getDb()->beginTransaction();
        Craft::$app->getCache()?->delete(Refreshes::FLAG);
        Craft::$app->getCache()?->delete(EdgePurges::FLAG);
        $this->originalSettings = $this->plugin()->getSettings()->toArray();
        $site                   = Craft::$app->getSites()->getPrimarySite();
        $this->originalBaseUrl  = (string) $site->getBaseUrl(parse: false);
        $this->originalWebRoot  = Craft::getAlias('@webroot');
        $this->webRoot          = sys_get_temp_dir() . '/p-cache-web-' . bin2hex(random_bytes(6));
        Craft::setAlias('@webroot', $this->webRoot);
    }

    /**
     * @throws Throwable
     */
    protected function tearDownCraft(): void
    {
        $this->craftTransaction?->rollBack();
        $this->setPrimaryBaseUrl($this->originalBaseUrl);

        if (null !== $this->originalWebAlias) {
            Craft::setAlias('@web', false === $this->originalWebAlias ? null : $this->originalWebAlias);
            $this->originalWebAlias = null;
        }

        foreach ($this->originalEnv as $name => [$server, $env]) {
            self::restoreServer($name, $server);
            self::restoreEnv($name, $env);
        }

        $this->originalEnv = [];
        Craft::$app->getCache()?->delete(Refreshes::FLAG);
        Craft::$app->getCache()?->delete(EdgePurges::FLAG);
        $this->plugin()->setSettings($this->originalSettings);
        $this->plugin()->takeServedPage();
        Craft::setAlias('@webroot', $this->originalWebRoot);
        Craft::$app->catchAll   = null;
        Craft::$app->controller = null;

        while (Craft::$app->getElements()->getIsCollectingCacheInfo()) {
            Craft::$app->getElements()->stopCollectingCacheInfo();
        }

        $response = Craft::$app->getResponse();

        if ($response instanceof Response) {
            $response->off(Response::EVENT_AFTER_PREPARE);
            $response->clear();
        }

        self::removeFolder($this->webRoot);
    }

    /**
     * Makes the primary site's base URL take its host from the request, with
     * no environment variable naming one, until tearDownCraft().
     *
     * @throws Throwable
     */
    protected function useRequestHost(): void
    {
        $this->originalWebAlias ??= Craft::getAlias('@web', throwException: false);
        $this->setPrimaryBaseUrl('@web');
        Craft::setAlias('@web', null);
        $this->setEnv('PRIMARY_SITE_URL', null);
        $this->setEnv('DEFAULT_SITE_URL', null);
    }
}
