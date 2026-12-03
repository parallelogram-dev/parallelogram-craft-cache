<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use DateInterval;
use DateTimeImmutable;
use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\EdgeCheck;
use parallelogram\cache\diagnostics\FolderCheck;
use parallelogram\cache\diagnostics\FolderState;
use parallelogram\cache\diagnostics\IncludeCheck;
use parallelogram\cache\diagnostics\PagesCheck;
use parallelogram\cache\diagnostics\QueueCheck;
use parallelogram\cache\diagnostics\ServingCheck;
use parallelogram\cache\diagnostics\ServingProbeInterface;
use parallelogram\cache\diagnostics\StampCheck;
use parallelogram\cache\diagnostics\SweepCheck;
use parallelogram\cache\diagnostics\UntaggedCheck;
use parallelogram\cache\edge\EdgeApiInterface;
use parallelogram\cache\models\Settings;
use parallelogram\cache\sweep\Sweeper;
use yii\base\Exception;

use function dirname;
use function is_dir;
use function is_writable;

/**
 * Runs every diagnostics check against the live site: its settings, tables,
 * cache folder, and one cached page requested over HTTP.
 *
 * @internal
 */
final readonly class Diagnostics
{
    public function __construct(
        private Settings $settings,
        private ServingProbeInterface $probe,
        private DateTimeImmutable $now,
        private ?EdgeApiInterface $edge = null,
        private ?string $includeFlag = null,
    ) {}

    /**
     * Whether PHP can write the folder, or create it where it doesn't exist
     * yet. The web root is always an absolute path, so this ends at `/` at
     * the latest.
     */
    private static function writable(string $folder): bool
    {
        while (! is_dir($folder)) {
            $folder = dirname($folder);
        }

        return is_writable($folder);
    }

    /**
     * @return list<Check>
     *
     * @throws Exception When project config can't be read for the build stamp.
     */
    public function checks(): array
    {
        return [
            $this->folder(),
            $this->stamp(),
            $this->pages(),
            SweepCheck::of((new DbSweepState())->get(Sweeper::LAST_RUN), $this->now),
            $this->queue(),
            UntaggedCheck::of(...DiagnosticsQueries::untagged()),
            $this->serving(),
            ...$this->include(),
            $this->edge(),
        ];
    }

    private function edge(): Check
    {
        if (! $this->settings->edgeCaching) {
            return EdgeCheck::off();
        }

        return EdgeCheck::of(($this->edge ?? EdgeServices::api($this->settings))->problem());
    }

    private function folder(): Check
    {
        $folder = Services::folder($this->settings);
        $state  = match (true) {
            ! $this->settings->enabled => FolderState::Off,
            self::writable($folder)    => FolderState::Writable,
            default                    => FolderState::Unwritable,
        };

        return FolderCheck::of($state, $folder);
    }

    /**
     * The include check, left out while edge caching is on: PHP then sends
     * every page and the include serves none.
     *
     * @return list<Check>
     */
    private function include(): array
    {
        return $this->settings->edgeCaching ? [] : [IncludeCheck::of($this->includeFlag)];
    }

    private function pages(): Check
    {
        $maxAge = $this->settings->maxAge;

        return PagesCheck::of(
            DiagnosticsQueries::pagesPerSite(),
            DiagnosticsQueries::agedPages($this->now->sub(new DateInterval("P{$maxAge}D"))),
            $maxAge,
        );
    }

    private function queue(): Check
    {
        return QueueCheck::of(
            DiagnosticsQueries::waiting(),
            DiagnosticsQueries::oldestPending(),
            $this->now,
            $this->settings->refreshDelay,
        );
    }

    private function serving(): Check
    {
        $url = DiagnosticsQueries::sampleUrl();

        if (null === $url) {
            return ServingCheck::nothingCached();
        }

        $plain    = $this->probe->probe($url);
        $bypassed = $this->probe->probe($url, $this->settings->bypassCookie);

        return $this->settings->edgeCaching
            ? ServingCheck::edge($url, $plain, $bypassed)
            : ServingCheck::of($url, $plain, $bypassed);
    }

    /**
     * @throws Exception
     */
    private function stamp(): Check
    {
        $files = Services::files($this->settings);
        $stamp = Services::stamp($this->settings);
        [$read, $stale] = DiagnosticsQueries::staleFiles($files, $stamp);

        return StampCheck::of($stamp->value, $files->readMarker(), $read, $stale);
    }
}
