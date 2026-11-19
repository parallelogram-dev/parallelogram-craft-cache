<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\elements\Entry;
use craft\events\InvalidateElementCachesEvent;
use craft\models\Section;
use craft\services\Elements;
use Override;
use parallelogram\cache\craft\RelationTags;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use parallelogram\craftkit\craft\CraftTagCollector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use yii\base\Event;

use function array_filter;
use function array_values;
use function reset;

/**
 * The IF Architecture case: a project page with a related-projects field
 * and a news listing. Its tags are collected the way Craft collects them
 * during a render, and purges use the tags Craft invalidates on a save.
 *
 * @internal
 */
#[CoversClass(RelationTags::class)]
#[Group('integration')]
#[Group('craft')]
final class SectionScopedPurgeTest extends TestCase
{
    use UsesCraftAppTrait;

    private const int LISTING_SECTION = 987_654;

    private const int PAGE_ID = 9_001;

    private const string PAGE_URL = 'https://if.test/project/a';

    private InMemoryPageIndex $index;

    /**
     * A saved-looking entry whose section is reported as `$sectionId`. Its
     * entry type is resolved against the sandbox's Pages section first,
     * because Craft looks the section up to find the type.
     *
     * @throws Throwable
     */
    private static function entryIn(?int $sectionId, int $id): Entry
    {
        $pages = self::pages();
        $types = $pages->getEntryTypes();
        $type  = reset($types);

        if (false === $type) {
            throw new RuntimeException('The Pages section has no entry type.');
        }

        $entry = new Entry(['id' => $id, 'sectionId' => $pages->id]);
        $entry->setTypeId((int) $type->id);
        $entry->getType();
        $entry->sectionId = $sectionId ?? $pages->id;

        return $entry;
    }

    /**
     * @return list<string>
     *
     * @throws Throwable
     */
    private static function invalidatedBy(Entry $entry): array
    {
        $tags    = [];
        $handler = static function (InvalidateElementCachesEvent $event) use (&$tags): void {
            $tags = array_values(array_filter($event->tags, is_string(...)));
        };

        Event::on(Elements::class, Elements::EVENT_INVALIDATE_CACHES, $handler);
        Craft::$app->getElements()->invalidateCachesForElement($entry);
        Event::off(Elements::class, Elements::EVENT_INVALIDATE_CACHES, $handler);

        return $tags;
    }

    /**
     * @throws RuntimeException When the sandbox has no Pages section.
     */
    private static function pages(): Section
    {
        return (
            Craft::$app->getEntries()->getSectionByHandle('pages')
                ?? throw new RuntimeException('The sandbox has no Pages section.')
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsThePageWhenAnUnrelatedEntryIsSaved(): void
    {
        static::assertSame([], $this->purger()->tags(self::invalidatedBy(self::entryIn(null, id: 9_002))));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesThePageWhenAnEntryIsPublishedInTheListingsSection(): void
    {
        $published = self::invalidatedBy(self::entryIn(self::LISTING_SECTION, id: 9_003));

        static::assertSame([self::PAGE_URL], $this->purger()->tags($published));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesThePageWhenItIsSavedWithNewRelations(): void
    {
        static::assertSame(
            [self::PAGE_URL],
            $this->purger()->tags(self::invalidatedBy(self::entryIn(null, self::PAGE_ID))),
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        RelationTags::register();

        $elements                        = Craft::$app->getElements();
        $page                            = new Entry(['id' => self::PAGE_ID]);
        $related                         = Entry::find();
        $related->eagerLoadSourceElement = $page;
        $collector                       = new CraftTagCollector($elements);

        $collector->start();
        $elements->collectCacheInfoForElement($page);
        $elements->collectCacheTags($related->getCacheTags());
        $elements->collectCacheTags(Entry::find()->sectionId([self::LISTING_SECTION])->getCacheTags());

        $this->index = new InMemoryPageIndex();
        $this->index->record(
            new CachedPage('if.test/project/a/index.html', self::PAGE_URL, 1),
            $collector->stop()->tags,
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }

    private function purger(): Purger
    {
        return new Purger($this->index, new InMemoryPageFiles());
    }
}
