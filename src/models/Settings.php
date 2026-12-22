<?php

declare(strict_types=1);

namespace parallelogram\cache\models;

use craft\base\Model;
use Override;
use parallelogram\cache\capture\CanonicalPath;
use parallelogram\cache\capture\QueryRules;
use parallelogram\cache\capture\UriRules;

use function in_array;
use function trim;

/**
 * Parallelogram Cache's settings, which deploy in project config (or come
 * from `config/p-cache.php`).
 *
 * @internal
 */
final class Settings extends Model
{
    public string $bypassCookie = 'p-cache-bypass';

    /**
     * Where cached pages are written, relative to the web root. nginx serves
     * them from the same path, so it must be inside the web root.
     */
    public string $cacheFolder = 'cache/p-cache';

    /**
     * The `$ENV_VAR` holding the Cloudflare API token, such as
     * `$CLOUDFLARE_API_TOKEN`. It needs the zone's Cache Purge and Zone Read
     * permissions.
     */
    public string $cloudflareApiToken = '';

    /**
     * The Cloudflare zone ID, or the `$ENV_VAR` holding it, such as
     * `$CLOUDFLARE_ZONE_ID`.
     */
    public string $cloudflareZoneId = '';

    /**
     * Whether Cloudflare may keep cached pages at the edge, purged by tag.
     */
    public bool $edgeCaching = false;

    /**
     * Seconds Cloudflare may keep a page before asking for it again
     * (`s-maxage`). Purges remove pages sooner; this bounds how stale a page
     * can get if a purge fails.
     */
    public int $edgeMaxAge = 300;

    /**
     * Starts every edge cache tag. Give each install that shares a
     * Cloudflare zone its own, so one can't purge another's pages.
     */
    public string $edgeTagPrefix = 'pc';

    public bool $enabled = true;

    /**
     * URI patterns never cached, as `['siteUid' => '', 'pattern' => '…', 'kind' => 'wildcard']`.
     *
     * @var list<array<array-key, mixed>>
     */
    public array $excludedUris = [];

    /**
     * Query parameters that still get the page's own file, e.g. tracking
     * parameters. A trailing `*` matches by prefix.
     *
     * @var list<string>
     */
    public array $ignoredParams = ['utm_*', 'gclid', 'fbclid'];

    /**
     * URI patterns that may be cached, as rows like the excluded ones.
     * An empty site UID means every site; `*` matches every URI.
     *
     * @var list<array<array-key, mixed>>
     */
    public array $includedUris = [['siteUid' => '', 'pattern' => '*', 'kind' => 'wildcard']];

    /**
     * How many days a cached page may live before the sweep deletes it.
     */
    public int $maxAge = 7;

    /**
     * The PHP command-line binary that renders pages for warming. Empty uses
     * the running binary on the command line, otherwise `php` on the PATH.
     */
    public string $phpBinary = '';

    /**
     * Query parameters cached as their own variant of a page. Any other
     * parameter (that isn't ignored) renders the page uncached. When
     * Craft's `pageTrigger` pages by query string (`?page`), its parameter
     * is allowed as well.
     *
     * @var list<string>
     */
    public array $queryParams = [];

    /**
     * Hosts whose pages may be cached, as host names or URLs; each takes
     * `$ENV_VAR`. Empty uses the hosts of the sites' base URLs, and caches
     * every host when one of them isn't absolute (`@web`).
     *
     * @var list<string>
     */
    public array $allowedHosts = [];

    /**
     * Seconds to wait after a purge before warming the purged pages again,
     * so a burst of saves is warmed by one job.
     */
    public int $refreshDelay = 10;

    /**
     * Whether purged pages are warmed again after a change.
     */
    public bool $refreshPurged = true;

    /**
     * The environment variable holding the build stamp. When it's empty,
     * project config's last change time is used instead.
     */
    public string $stampVariable = 'VERSION';

    /**
     * The site URL used for `@web` on the command line, where there's no
     * request to read it from. Takes an environment variable such as
     * `$DEFAULT_SITE_URL`. Empty uses `DEFAULT_SITE_URL` when it's set,
     * otherwise the primary site's base URL when that's absolute.
     */
    public string $warmBaseUrl = '';

    /**
     * How many pages each warming job renders before handing on to the next.
     */
    public int $warmBatchSize = 25;

    /**
     * Seconds a page may take to render while warming before it's stopped.
     */
    public int $warmTimeout = 60;

    /**
     * The query rules, with the parameter Craft pages by (if it pages by
     * query string) allowed too.
     *
     * @param string $pageTrigger Craft's `pageTrigger` setting.
     */
    public function queryRules(string $pageTrigger): QueryRules
    {
        $pageParam = (new CanonicalPath($pageTrigger))->queryParam();
        $allowed   = $this->queryParams;

        if (null !== $pageParam && ! in_array($pageParam, $allowed, strict: true)) {
            $allowed[] = $pageParam;
        }

        return new QueryRules($allowed, $this->ignoredParams);
    }

    public function uriRules(): UriRules
    {
        return new UriRules(
            SettingsChecks::patterns($this->includedUris),
            SettingsChecks::patterns($this->excludedUris),
        );
    }

    public function validateCacheFolder(string $attribute): void
    {
        $this->cacheFolder = trim($this->cacheFolder, characters: '/');
        $error             = SettingsChecks::folderError($this->cacheFolder);

        if (null !== $error) {
            $this->addError($attribute, $error);
        }
    }

    /**
     * Checks one of the list settings (parameter names or URI patterns).
     */
    public function validateList(string $attribute): void
    {
        $errors = match ($attribute) {
            'queryParams'   => SettingsChecks::paramErrors($this->queryParams),
            'ignoredParams' => SettingsChecks::paramErrors($this->ignoredParams),
            'includedUris'  => SettingsChecks::patternErrors($this->includedUris),
            default         => SettingsChecks::patternErrors($this->excludedUris),
        };

        foreach ($errors as $error) {
            $this->addError($attribute, $error);
        }
    }

    /**
     * @return array<int, array<array-key, mixed>>
     */
    #[Override]
    protected function defineRules(): array
    {
        return [
            [
                ['cacheFolder', 'bypassCookie', 'stampVariable', 'phpBinary', 'cloudflareZoneId', 'cloudflareApiToken'],
                'trim',
            ],
            [['cacheFolder', 'bypassCookie'], 'required'],
            [['enabled', 'refreshPurged', 'edgeCaching'], 'boolean'],
            [['edgeMaxAge'], 'integer', 'min' => 1],
            [['edgeTagPrefix'], 'match', 'pattern' => '/^[a-z0-9]{1,16}$/'],
            [
                ['cloudflareZoneId', 'cloudflareApiToken'],
                'required',
                'when' => static fn(self $settings): bool => $settings->edgeCaching,
            ],
            [['refreshDelay'], 'integer', 'min' => 0],
            [['warmBatchSize', 'warmTimeout'], 'integer', 'min' => 1],
            [['maxAge'], 'integer', 'min' => 1],
            [['cacheFolder'], 'validateCacheFolder'],
            [['bypassCookie'], 'match', 'pattern' => '/^[A-Za-z0-9_-]+$/'],
            [['queryParams', 'ignoredParams'], 'filter', 'filter' => SettingsChecks::names(...)],
            [['includedUris', 'excludedUris'], 'filter', 'filter' => UriRows::fromForm(...)],
            [['queryParams', 'ignoredParams', 'includedUris', 'excludedUris'], 'validateList'],
        ];
    }
}
