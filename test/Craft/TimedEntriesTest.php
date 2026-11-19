<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\elements\Entry;
use craft\events\InvalidateElementCachesEvent;
use craft\services\Elements;
use DateTime;
use DateTimeImmutable;
use Override;
use parallelogram\cache\craft\TimedEntries;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Event;
use yii\base\Exception;

use function array_map;
use function implode;
use function in_array;
use function strval;

/**
 * Entries in the sandbox's Pages channel going live and expiring.
 *
 * @internal
 */
#[CoversClass(TimedEntries::class)]
#[Group('integration')]
#[Group('craft')]
final class TimedEntriesTest extends TestCase
{
    use UsesCraftAppTrait;

    /**
     * @var list<string>
     */
    private array $invalidated = [];

    /**
     * @throws Throwable
     */
    #[Test]
    public function invalidatesEntriesThatWentLiveOrExpiredInTheSpan(): void
    {
        $live    = $this->entry('Goes live', postDate: '2026-11-20 10:05:00');
        $expired = $this->entry('Expires', postDate: '2026-01-01 00:00:00', expiryDate: '2026-11-20 10:10:00');
        $earlier = $this->entry('Went live earlier', postDate: '2026-11-20 09:00:00');
        $this->invalidated = [];

        $count = (new TimedEntries())->invalidate(
            new DateTimeImmutable('2026-11-20T10:00:00+00:00'),
            new DateTimeImmutable('2026-11-20T10:10:00+00:00'),
        );

        static::assertSame([2, true, true, false], [
            $count,
            in_array("element::{$live->id}", $this->invalidated, strict: true),
            in_array("element::{$expired->id}", $this->invalidated, strict: true),
            in_array("element::{$earlier->id}", $this->invalidated, strict: true),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        Event::on(
            Elements::class,
            Elements::EVENT_INVALIDATE_CACHES,
            function (InvalidateElementCachesEvent $event): void {
                $this->invalidated = [...$this->invalidated, ...array_map(strval(...), $event->tags)];
            },
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        Event::off(Elements::class, Elements::EVENT_INVALIDATE_CACHES);
        $this->tearDownCraft();
    }

    /**
     * @throws Throwable
     */
    private function entry(string $title, string $postDate, ?string $expiryDate = null): Entry
    {
        $section = Craft::$app->getEntries()->getSectionByHandle('pages') ?? throw new Exception(
            'The sandbox has no Pages section.',
        );
        $entry             = new Entry();
        $entry->sectionId  = $section->id;
        $entry->typeId     = (int) ($section->getEntryTypes()[0]->id ?? 0);
        $entry->title      = $title;
        $entry->postDate   = new DateTime("{$postDate} UTC");
        $entry->expiryDate = null === $expiryDate ? null : new DateTime("{$expiryDate} UTC");

        if (! Craft::$app->getElements()->saveElement($entry)) {
            throw new Exception('The test entry could not be saved: ' . implode(' ', $entry->getFirstErrors()));
        }

        return $entry;
    }
}
