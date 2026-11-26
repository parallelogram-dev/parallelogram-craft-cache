<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\db\Query;
use craft\helpers\Db;
use DateTimeImmutable;
use Override;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\index\PageAgesInterface;
use parallelogram\cache\index\PageIndexInterface;
use parallelogram\cache\index\TagKey;
use parallelogram\cache\support\Dates;
use parallelogram\cache\support\Row;
use Throwable;
use yii\db\Exception;

use function array_map;
use function sha1;

use const SORT_ASC;

/**
 * The page index in two tables: one row per cached page, and an indexed join
 * of pages to the tags each one used.
 *
 * @internal
 */
final readonly class DbPageIndex implements PageIndexInterface, PageAgesInterface
{
    public const string PAGES = '{{%pcache_pages}}';

    public const string TAGS = '{{%pcache_pagetags}}';

    /**
     * @return list<CachedPage>
     */
    private static function pages(Query $query): array
    {
        $pages = [];

        /** @var array<array-key, mixed> $row */
        foreach ($query->all() as $row) {
            $pages[] = new CachedPage(
                Row::string($row, key: 'path'),
                Row::string($row, key: 'url'),
                Row::int($row, key: 'siteId'),
            );
        }

        return $pages;
    }

    private static function query(): Query
    {
        return (new Query())->select(['path', 'url', 'siteId'])
            ->from(self::PAGES)
            ->orderBy(['id' => SORT_ASC]);
    }

    #[Override]
    public function all(): array
    {
        return self::pages(self::query());
    }

    /**
     * @throws Exception
     */
    #[Override]
    public function clear(): void
    {
        Db::delete(self::PAGES);
    }

    #[Override]
    public function forSite(int $siteId): array
    {
        return self::pages(self::query()->where(['siteId' => $siteId]));
    }

    #[Override]
    public function forTags(array $tags): array
    {
        $pageIds = (new Query())->select(['pageId'])
            ->from(self::TAGS)
            ->where(['tag' => TagKey::ofAll($tags)]);

        return self::pages(self::query()->where(['id' => $pageIds]));
    }

    #[Override]
    public function olderThan(DateTimeImmutable $before): array
    {
        return self::pages(self::query()->where(['<', 'dateCreated', Db::prepareDateForDb($before)]));
    }

    #[Override]
    public function oldest(): ?DateTimeImmutable
    {
        return Dates::fromDb(
            (new Query())->from(self::PAGES)
                ->min('dateCreated'),
        );
    }

    /**
     * Replaces the page's row and tags in one transaction, so a request
     * recording the same page at the same moment waits for this one instead
     * of deleting the row before its tags are in.
     *
     * @throws Throwable
     */
    #[Override]
    public function record(CachedPage $page, array $tags): void
    {
        $db = Craft::$app->getDb();
        $db->transaction(
            /** @throws Exception */
            function () use ($db, $page, $tags): void {
                $this->remove([$page]);
                Db::insert(self::PAGES, [
                    'siteId'   => $page->siteId,
                    'pathHash' => sha1($page->path),
                    'path'     => $page->path,
                    'url'      => $page->url,
                ]);

                $pageId = (int) $db->getLastInsertID();
                $rows   = array_map(
                    /** @return array{int, string} */
                    static fn(string $tag): array => [$pageId, $tag],
                    TagKey::ofAll($tags),
                );

                if ([] !== $rows) {
                    Db::batchInsert(self::TAGS, ['pageId', 'tag'], $rows);
                }
            },
        );
    }

    /**
     * @throws Exception
     */
    #[Override]
    public function remove(array $pages): void
    {
        Db::delete(self::PAGES, ['pathHash' => array_map(
            static fn(CachedPage $page): string => sha1($page->path),
            $pages,
        )]);
    }
}
