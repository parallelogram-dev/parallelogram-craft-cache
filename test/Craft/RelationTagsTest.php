<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\elements\Entry;
use craft\events\DefineValueEvent;
use Override;
use parallelogram\cache\craft\RelationTags;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;

use function in_array;

/**
 * How a relation field's query is tagged once {@see RelationTags} is
 * registered, using Craft's own query tagging.
 *
 * @internal
 */
#[CoversClass(RelationTags::class)]
#[Group('integration')]
#[Group('craft')]
final class RelationTagsTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string ANY_ENTRY = 'element::craft\elements\Entry::*';

    /**
     * @throws Throwable
     */
    #[Test]
    public function ignoresEventsThatDontComeFromAnElementQuery(): void
    {
        $event = new DefineValueEvent(['sender' => new stdClass(), 'value' => []]);

        RelationTags::narrow($event);

        static::assertSame([], $event->value);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTheBroadTagForAQueryWithoutAScopeOrSource(): void
    {
        static::assertTrue(in_array(self::ANY_ENTRY, Entry::find()->getCacheTags(), strict: true));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTheBroadTagWhenAncestorsAreTurnedOff(): void
    {
        $query             = Entry::find();
        $query->ancestorOf = false;

        static::assertTrue(in_array(self::ANY_ENTRY, $query->getCacheTags(), strict: true));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsTheBroadTagWhenTheSourceElementIsUnsaved(): void
    {
        $query                         = Entry::find();
        $query->eagerLoadSourceElement = new Entry();

        static::assertTrue(in_array(self::ANY_ENTRY, $query->getCacheTags(), strict: true));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesAScopedQueryAlone(): void
    {
        $query                         = Entry::find()->sectionId([7]);
        $query->eagerLoadSourceElement = new Entry(['id' => 42]);

        static::assertSame(
            ['element', 'element::craft\elements\Entry', 'element::craft\elements\Entry::section:7'],
            $query->getCacheTags(),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function tagsAnAncestorsQueryByIdWithThatElement(): void
    {
        static::assertSame(
            ['element', 'element::craft\elements\Entry', 'element::43'],
            Entry::find()->ancestorOf(43)->getCacheTags(),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function tagsAnAncestorsQueryWithItsElement(): void
    {
        static::assertSame(
            ['element', 'element::craft\elements\Entry', 'element::44'],
            Entry::find()
                ->ancestorOf(new Entry(['id' => 44]))
                ->getCacheTags(),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function tagsARelationFieldQueryWithItsSourceElement(): void
    {
        $query                         = Entry::find();
        $query->eagerLoadSourceElement = new Entry(['id' => 42]);

        static::assertSame(['element', 'element::craft\elements\Entry', 'element::42'], $query->getCacheTags());
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        RelationTags::register();
        RelationTags::register();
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
