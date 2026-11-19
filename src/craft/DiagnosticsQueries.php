<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\db\Query;
use craft\helpers\Db;
use DateTimeImmutable;
use parallelogram\cache\store\PageFilesInterface;
use parallelogram\cache\store\Stamp;
use parallelogram\cache\support\Dates;
use parallelogram\cache\support\Row;

use function array_map;
use function array_values;
use function is_string;
use function strval;

use const SORT_ASC;
use const SORT_DESC;

/**
 * The figures the diagnostics page reports, read from the plugin's tables
 * and the cache folder.
 *
 * @internal
 */
final class DiagnosticsQueries
{
    /**
     * How many of the oldest cached files are read to look for another
     * build's stamp.
     */
    private const int STAMP_SAMPLE = 50;

    public static function agedPages(DateTimeImmutable $before): int
    {
        return (int) (new Query())->from(DbPageIndex::PAGES)
            ->where(['<', 'dateCreated', Db::prepareDateForDb($before)])
            ->count();
    }

    /**
     * When the longest-waiting purged URL was added, if any is waiting.
     */
    public static function oldestPending(): ?DateTimeImmutable
    {
        return Dates::fromDb(
            (new Query())->from(DbPendingUrls::TABLE)
                ->min('dateCreated'),
        );
    }

    /**
     * Cached pages by site name.
     *
     * @return array<string, int>
     */
    public static function pagesPerSite(): array
    {
        $counts = [];

        /** @var array<array-key, mixed> $row */
        foreach ((new Query())->select(['siteId', 'pages' => 'COUNT(*)'])
            ->from(DbPageIndex::PAGES)
            ->groupBy(['siteId'])
            ->orderBy(['siteId' => SORT_ASC])
            ->all() as $row) {
            $siteId = Row::int($row, key: 'siteId');
            $name   = Craft::$app->getSites()->getSiteById($siteId, withDisabled: true)->name ?? "Site {$siteId}";
            $counts[$name] = Row::int($row, key: 'pages');
        }

        return $counts;
    }

    /**
     * The URL of the most recently cached page, to test serving with.
     */
    public static function sampleUrl(): ?string
    {
        $url = (new Query())->select(['url'])
            ->from(DbPageIndex::PAGES)
            ->orderBy(['id' => SORT_DESC])
            ->scalar();

        return is_string($url) ? $url : null;
    }

    /**
     * Reads the oldest cached files and counts those carrying another build's
     * stamp.
     *
     * @return array{int, int} How many were read, and how many were stale.
     */
    public static function staleFiles(PageFilesInterface $files, Stamp $stamp): array
    {
        $paths = (new Query())->select(['path'])
            ->from(DbPageIndex::PAGES)
            ->orderBy(['dateCreated' => SORT_ASC, 'id' => SORT_ASC])
            ->limit(self::STAMP_SAMPLE)
            ->column();
        $read  = 0;
        $stale = 0;

        foreach (array_map(strval(...), $paths) as $path) {
            $html = $files->read($path);

            if (null === $html) {
                continue;
            }

            ++$read;
            $stale += $stamp->isOn($html) ? 0 : 1;
        }

        return [$read, $stale];
    }

    /**
     * Pages that recorded no element tag while rendering.
     *
     * @return array{int, list<string>} How many, and up to five of their URLs.
     */
    public static function untagged(): array
    {
        $tagged = (new Query())->select(['pageId'])
            ->from(DbPageIndex::TAGS)
            ->where(['like', 'tag', 'element::%', false]);
        $query = (new Query())->from(DbPageIndex::PAGES)
            ->where(['not in', 'id', $tagged]);
        $urls = (clone $query)->select(['url'])
            ->orderBy(['id' => SORT_ASC])
            ->limit(5)
            ->column();

        return [(int) $query->count(), array_values(array_map(strval(...), $urls))];
    }

    public static function waiting(): int
    {
        return WarmServices::pending()->count();
    }
}
