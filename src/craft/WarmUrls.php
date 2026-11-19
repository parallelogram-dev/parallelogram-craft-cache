<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\base\ElementInterface;
use craft\elements\Category;
use craft\elements\db\ElementQuery;
use craft\elements\Entry;
use craft\models\Site;
use parallelogram\craftkit\craft\UrlProviders;
use parallelogram\craftkit\urls\SiteUrl;

use function array_filter;
use function array_keys;
use function array_map;
use function array_slice;
use function array_values;
use function count;

use const SORT_ASC;

/**
 * The URLs a full warm visits: every URL a registered provider lists (such
 * as Parallelogram SEO's sitemap), or, when no provider is registered, the
 * URLs of each site's live entries and categories.
 *
 * @internal
 */
final class WarmUrls
{
    /**
     * @param int|null $siteId Null for every site.
     * @param int      $limit  The most URLs to return; 0 for no limit.
     *
     * @return list<string>
     */
    public static function collect(?int $siteId, int $limit = 0): array
    {
        $registry = UrlProviders::collect();
        $urls     = [];

        foreach (self::sites($siteId) as $site) {
            $siteUrls = [] === $registry->all()
                ? self::elementUrls((int) $site->id)
                : array_map(static fn(SiteUrl $url): string => $url->url, $registry->urlsForSite((int) $site->id));

            foreach ($siteUrls as $url) {
                $urls[$url] = true;
            }

            if ($limit > 0 && count($urls) >= $limit) {
                break;
            }
        }

        $list = array_keys($urls);

        return $limit > 0 ? array_slice($list, offset: 0, length: $limit) : $list;
    }

    /**
     * @return list<ElementInterface>
     */
    private static function elements(ElementQuery $query): array
    {
        return array_values(array_filter(
            $query->all(),
            static fn(mixed $element): bool => $element instanceof ElementInterface,
        ));
    }

    /**
     * @return list<string>
     */
    private static function elementUrls(int $siteId): array
    {
        $urls = [];

        foreach ([Entry::find(), Category::find()] as $query) {
            foreach (self::elements(self::live($query, $siteId)) as $element) {
                $urls[] = (string) $element->getUrl();
            }
        }

        return array_values(array_filter($urls, static fn(string $url): bool => '' !== $url));
    }

    /**
     * @template T of ElementQuery
     *
     * @param T $query
     *
     * @return T
     */
    private static function live(ElementQuery $query, int $siteId): ElementQuery
    {
        $query->siteId($siteId)->status('live')->uri(':notempty:')->orderBy(['elements.id' => SORT_ASC]);

        return $query;
    }

    /**
     * @return list<Site>
     */
    private static function sites(?int $siteId): array
    {
        $sites = Craft::$app->getSites();

        if (null === $siteId) {
            return array_values($sites->getAllSites());
        }

        $site = $sites->getSiteById($siteId);

        return null === $site ? [] : [$site];
    }
}
