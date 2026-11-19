<?php

declare(strict_types=1);

namespace parallelogram\cache\sweep;

use DateInterval;
use DateTimeImmutable;
use parallelogram\cache\index\PageAgesInterface;
use parallelogram\cache\purge\Purger;
use parallelogram\cache\store\StorageException;

/**
 * The timed clean-up a cron job runs every few minutes:
 *
 * - entries whose post date or expiry date passed since the last sweep have
 *   their caches invalidated, which purges the pages showing them;
 * - pages older than the max age are deleted;
 * - at most once an hour, the index and the cache folder are brought back
 *   into line.
 *
 * @api
 */
final readonly class Sweeper
{
    public const string LAST_RUN = 'sweep';

    public const string LAST_ORPHAN_CHECK = 'orphans';

    private const string ORPHAN_INTERVAL = 'PT1H';

    public function __construct(
        private SweepStateInterface $state,
        private TimedEntriesInterface $entries,
        private PageAgesInterface $ages,
        private Purger $purger,
        private OrphanCleaner $orphans,
    ) {}

    /**
     * @param DateTimeImmutable $agedBefore Pages rendered before this are deleted.
     *
     * @throws StorageException
     */
    public function sweep(DateTimeImmutable $now, DateTimeImmutable $agedBefore): SweepResult
    {
        $window = SweepWindow::between($this->state->get(self::LAST_RUN), $this->ages->oldest(), $now);
        $start  = $window->start();
        $timed  = null === $start ? 0 : $this->entries->invalidate($start, $now);
        $aged   = $this->purger->pages($this->ages->olderThan($agedBefore));

        $this->state->set(self::LAST_RUN, $now);

        return new SweepResult($timed, $aged, $this->orphans($now));
    }

    /**
     * @throws StorageException
     */
    private function orphans(DateTimeImmutable $now): ?OrphanResult
    {
        $checked = $this->state->get(self::LAST_ORPHAN_CHECK);

        if (null !== $checked && $checked > $now->sub(new DateInterval(self::ORPHAN_INTERVAL))) {
            return null;
        }

        $result = $this->orphans->clean($now);
        $this->state->set(self::LAST_ORPHAN_CHECK, $now);

        return $result;
    }
}
