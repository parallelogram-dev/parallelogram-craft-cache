<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use Craft;
use craft\elements\Entry;
use craft\helpers\Db;
use DateTimeImmutable;
use Override;
use parallelogram\cache\sweep\TimedEntriesInterface;

use function count;

/**
 * Finds entries that went live or expired in a span of time, in any site and
 * status, and invalidates their caches as a save would: Craft announces the
 * invalidated tags, and the page cache purges what showed them (including
 * listing pages, through the entry's section).
 *
 * @internal
 */
final readonly class TimedEntries implements TimedEntriesInterface
{
    #[Override]
    public function invalidate(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        $after = Db::prepareDateForDb($from);
        $until = Db::prepareDateForDb($to);
        /** @var list<Entry> $entries */
        $entries = Entry::find()
            ->site('*')
            ->unique()
            ->status(null)
            ->andWhere([
                'or',
                ['and', ['>', 'entries.postDate', $after], ['<=', 'entries.postDate', $until]],
                ['and', ['>', 'entries.expiryDate', $after], ['<=', 'entries.expiryDate', $until]],
            ])
            ->all();

        foreach ($entries as $entry) {
            Craft::$app->getElements()->invalidateCachesForElement($entry);
        }

        return count($entries);
    }
}
