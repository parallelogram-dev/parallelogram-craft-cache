<?php

declare(strict_types=1);

namespace parallelogram\cache\edge;

use Psr\Http\Message\ResponseInterface;

use function is_array;
use function is_string;
use function json_decode;
use function max;
use function min;
use function trim;

/**
 * What a Cloudflare API response says: whether it worked, Cloudflare's
 * first error message otherwise, and whether trying again could help (rate
 * limited, or failing on Cloudflare's side).
 *
 * @api
 */
final readonly class CloudflareAnswer
{
    private const int LONGEST_WAIT = 10;

    public function __construct(
        public bool $success,
        public string $problem,
        public bool $retryable,
        private int $retryAfter = 0,
    ) {}

    public static function of(ResponseInterface $response): self
    {
        /** @var mixed $decoded */
        $decoded = json_decode((string) $response->getBody(), associative: true);
        $body    = is_array($decoded) ? $decoded : [];
        $status  = $response->getStatusCode();

        return new self(
            true === ($body['success'] ?? null),
            self::error($body, $status),
            429 === $status || $status >= 500,
            (int) $response->getHeaderLine('Retry-After'),
        );
    }

    /**
     * @param array<array-key, mixed> $body
     */
    private static function error(array $body, int $status): string
    {
        /** @var mixed $errors */
        $errors = $body['errors'] ?? null;
        $first  = is_array($errors) && is_array($errors[0] ?? null) ? $errors[0] : [];

        /** @var mixed $message */
        $message = $first['message'] ?? null;

        return is_string($message) && '' !== trim($message) ? $message : "Cloudflare answered {$status}.";
    }

    /**
     * Seconds to wait before the next attempt: as long as `Retry-After`
     * asks, otherwise the attempt number, and never more than 10.
     */
    public function wait(int $attempt): int
    {
        return min(self::LONGEST_WAIT, max(1, $this->retryAfter > 0 ? $this->retryAfter : $attempt));
    }
}
