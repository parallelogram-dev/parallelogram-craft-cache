<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

use Closure;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Override;
use SensitiveParameter;

use function max;
use function sleep;

/**
 * Cloudflare's purge API for one zone, with an API token
 * (https://developers.cloudflare.com/api/resources/cache/methods/purge/).
 *
 * Purging by tag, hostname or prefix is open to every plan, with up to 100
 * items a request; the Free plan allows 5 such requests a minute and a
 * burst of 25. Purging by URL also takes up to 100 a request on every plan
 * but Enterprise (https://developers.cloudflare.com/cache/how-to/purge-cache/).
 * A request that's rate limited or fails on Cloudflare's side is tried
 * again, up to three times in all, waiting as long as `Retry-After` asks (at
 * most 10 seconds).
 *
 * @api
 */
final readonly class CloudflareApi implements EdgeApiInterface
{
    public const int BATCH = 100;

    private const int ATTEMPTS = 3;

    private const string BASE = 'https://api.cloudflare.com/client/v4/zones/';

    private const string MISSING = "Cloudflare's zone ID or API token isn't set.";

    private Closure $sleep;

    /**
     * @param (Closure(int): void)|null $sleep Waits the given seconds between attempts.
     */
    public function __construct(
        private ClientInterface $client,
        private string $zoneId,
        #[SensitiveParameter]
        private string $token,
        ?Closure $sleep = null,
    ) {
        $this->sleep = $sleep ?? static function (int $seconds): void {
            sleep(max(0, $seconds));
        };
    }

    #[Override]
    public function problem(): ?string
    {
        if ($this->isMissing()) {
            return self::MISSING;
        }

        try {
            $response = $this->client->request('GET', self::BASE . $this->zoneId, $this->options());
        } catch (GuzzleException $exception) {
            return "Cloudflare couldn't be reached: {$exception->getMessage()}";
        }

        $answer = CloudflareAnswer::of($response);

        return $answer->success ? null : $answer->problem;
    }

    #[Override]
    public function purgeTags(array $tags): void
    {
        $this->purge(['tags' => $tags]);
    }

    #[Override]
    public function purgeUrls(array $urls): void
    {
        $this->purge(['files' => $urls]);
    }

    private function isMissing(): bool
    {
        return '' === $this->zoneId || '' === $this->token;
    }

    /**
     * @param array<string, mixed> $json
     *
     * @return array<string, mixed>
     */
    private function options(array $json = []): array
    {
        $options = [
            'headers'     => ['Authorization' => "Bearer {$this->token}"],
            'http_errors' => false,
            'timeout'     => 10,
        ];

        if ([] !== $json) {
            $options['json'] = $json;
        }

        return $options;
    }

    /**
     * @param array<string, list<string>> $json
     *
     * @throws EdgeApiException
     */
    private function purge(array $json): void
    {
        if ($this->isMissing()) {
            throw new EdgeApiException(self::MISSING);
        }

        $url      = self::BASE . $this->zoneId . '/purge_cache';
        $problem  = '';
        $rejected = false;

        for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
            try {
                $response = $this->client->request('POST', $url, $this->options($json));
            } catch (GuzzleException $exception) {
                $problem  = "Cloudflare couldn't be reached: {$exception->getMessage()}";
                $rejected = false;
                ($this->sleep)($attempt);
                continue;
            }

            $answer = CloudflareAnswer::of($response);

            if ($answer->success) {
                return;
            }

            $problem  = $answer->problem;
            $rejected = ! $answer->retryable;

            if (! $answer->retryable) {
                break;
            }

            ($this->sleep)($answer->wait($attempt));
        }

        throw new EdgeApiException($problem, $rejected);
    }
}
