<?php

declare(strict_types=1);

namespace parallelogram\cache\models;

use craft\base\Model;
use Override;
use parallelogram\cache\capture\QueryRules;
use parallelogram\cache\capture\UriRules;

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

    public bool $enabled = true;

    /**
     * URI patterns never cached, as `['siteUid' => '', 'pattern' => '…']`.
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
     * URI patterns that may be cached, as `['siteUid' => '', 'pattern' => '…']`.
     * An empty site UID means every site; `*` matches every URI.
     *
     * @var list<array<array-key, mixed>>
     */
    public array $includedUris = [['siteUid' => '', 'pattern' => '*']];

    /**
     * How many days a cached page may live before the sweep deletes it.
     */
    public int $maxAge = 7;

    /**
     * Query parameters cached as their own variant of a page.
     *
     * @var list<string>
     */
    public array $queryParams = ['page'];

    /**
     * The environment variable holding the build stamp. When it's empty,
     * project config's last change time is used instead.
     */
    public string $stampVariable = 'VERSION';

    public function queryRules(): QueryRules
    {
        return new QueryRules($this->queryParams, $this->ignoredParams);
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
            [['cacheFolder', 'bypassCookie', 'stampVariable'], 'trim'],
            [['cacheFolder', 'bypassCookie'], 'required'],
            [['enabled'], 'boolean'],
            [['maxAge'], 'integer', 'min' => 1],
            [['cacheFolder'], 'validateCacheFolder'],
            [['bypassCookie'], 'match', 'pattern' => '/^[A-Za-z0-9_-]+$/'],
            [['queryParams', 'ignoredParams'], 'filter', 'filter' => SettingsChecks::names(...)],
            [['queryParams', 'ignoredParams', 'includedUris', 'excludedUris'], 'validateList'],
        ];
    }
}
