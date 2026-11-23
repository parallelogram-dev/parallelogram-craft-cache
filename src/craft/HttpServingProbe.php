<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Override;
use parallelogram\cache\capture\CacheHeader;
use parallelogram\cache\diagnostics\ProbeResponse;
use parallelogram\cache\diagnostics\ServingProbeInterface;

use function implode;
use function str_contains;
use function strtoupper;

/**
 * Requests a cached URL over HTTP for the diagnostics page, without
 * following redirects, the way a visitor's browser would ask for it.
 *
 * @internal
 */
final readonly class HttpServingProbe implements ServingProbeInterface
{
    private const string STAMP = 'Cached by Parallelogram Cache';

    public function __construct(
        private ClientInterface $client,
    ) {}

    #[Override]
    public function probe(string $url, ?string $cookie = null): ?ProbeResponse
    {
        $headers = null === $cookie ? [] : ['Cookie' => "{$cookie}=1"];

        try {
            $response = $this->client->request('GET', $url, [
                'headers'         => $headers,
                'http_errors'     => false,
                'allow_redirects' => false,
                'timeout'         => 5,
            ]);
        } catch (GuzzleException) {
            return null;
        }

        return new ProbeResponse(
            $response->getStatusCode(),
            implode(', ', $response->getHeader(CacheHeader::NAME)),
            str_contains((string) $response->getBody(), self::STAMP),
            'HIT' === strtoupper($response->getHeaderLine('cf-cache-status')),
        );
    }
}
