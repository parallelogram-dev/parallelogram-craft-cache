<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

/**
 * Sends waiting purges to the edge a batch at a time, as the API accepts them, and forgets
 * each batch once it's been purged. A batch that fails stays waiting.
 *
 * @api
 */
final readonly class EdgePurger
{
    public function __construct(
        private PendingPurgesInterface $pending,
        private EdgeApiInterface $api,
        private int $batch = CloudflareApi::BATCH,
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
     * @throws EdgeApiException
     */
    private function send(EdgePurge $purge): void
    {
        if ([] !== $purge->tags) {
            $this->api->purgeTags($purge->tags);
            $this->pending->done(new EdgePurge($purge->tags));
        }

        if ([] !== $purge->urls) {
            $this->api->purgeUrls($purge->urls);
            $this->pending->done(new EdgePurge(urls: $purge->urls));
        }
    }
}
