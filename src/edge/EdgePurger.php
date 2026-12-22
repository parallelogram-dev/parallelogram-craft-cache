<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

use Closure;

use function array_slice;
use function count;
use function intdiv;

/**
 * Sends waiting purges to the edge a batch at a time, as the API accepts them, and forgets
 * each batch once it's been purged. A batch that fails stays waiting.
 *
 * When the edge rejects a batch of URLs outright (a firewall blocking one of them, say) while
 * the credentials are fine (refused credentials fail every URL alike, so those are passed on), the batch is split until the refused URLs are found. The rest are
 * purged, and the refused ones are dropped from the waiting list, so one bad URL can't keep
 * every other from being purged. At most ten are dropped in one run; if more are refused, the
 * refusal is passed on and nothing further is forgotten.
 *
 * @api
 */
final readonly class EdgePurger
{
    private const int MOST_DROPPED = 10;

    /**
     * @param (Closure(list<string>): void)|null $dropped Told which URLs were dropped because the edge refused them.
     */
    public function __construct(
        private PendingPurgesInterface $pending,
        private EdgeApiInterface $api,
        private int $batch = CloudflareApi::BATCH,
        private ?Closure $dropped = null,
    ) {}

    /**
     * Purges one batch of waiting tags and one of waiting URLs.
     *
     * @return bool Whether anything was waiting.
     *
     * @throws EdgeApiException When the edge refuses a purge.
     */
    public function run(): bool
    {
        $purge = $this->pending->peek($this->batch);

        if ($purge->isEmpty()) {
            return false;
        }

        $this->send($purge);

        return true;
    }

    /**
     * @param list<string> $urls
     *
     * @return list<string> The URLs dropped.
     *
     * @throws EdgeApiException
     */
    private function attempt(array $urls, int $room, EdgeApiException $refusal): array
    {
        try {
            $this->api->purgeUrls($urls);
            $this->pending->done(new EdgePurge(urls: $urls));

            return [];
        } catch (EdgeApiException $exception) {
            if (! $exception->rejected) {
                throw $exception;
            }

            return $this->isolate($urls, $room, $refusal);
        }
    }

    /**
     * Purges the URLs that the edge accepts, and drops the ones it refuses.
     *
     * @param list<string> $urls
     *
     * @return list<string> The URLs dropped.
     *
     * @throws EdgeApiException The refusal, once more than the most allowed would be dropped.
     */
    private function isolate(array $urls, int $room, EdgeApiException $refusal): array
    {
        if (1 === count($urls)) {
            if ($room < 1) {
                throw $refusal;
            }

            $this->pending->done(new EdgePurge(urls: $urls));

            return $urls;
        }

        $half = intdiv(
            num1: count($urls),
            num2: 2,
        );
        $first  = $this->attempt(array_slice($urls, offset: 0, length: $half), $room, $refusal);
        $second = $this->attempt(array_slice($urls, $half), $room - count($first), $refusal);

        return [...$first, ...$second];
    }

    /**
     * @throws EdgeApiException
     */
    private function send(EdgePurge $purge): void
    {
        if ([] !== $purge->tags) {
            $this->api->purgeTags($purge->tags);
            $this->pending->done(new EdgePurge($purge->tags));
        }

        if ([] !== $purge->urls) {
            $this->sendUrls($purge->urls);
        }
    }

    /**
     * @param non-empty-list<string> $urls
     *
     * @throws EdgeApiException
     */
    private function sendUrls(array $urls): void
    {
        try {
            $this->api->purgeUrls($urls);
            $this->pending->done(new EdgePurge(urls: $urls));

            return;
        } catch (EdgeApiException $refusal) {
            if (! $refusal->rejected || null !== $this->api->problem()) {
                throw $refusal;
            }
        }

        $dropped = $this->isolate($urls, self::MOST_DROPPED, $refusal);

        if ([] !== $dropped && null !== $this->dropped) {
            ($this->dropped)($dropped);
        }
    }
}
