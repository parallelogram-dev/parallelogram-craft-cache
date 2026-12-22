<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\edge\EdgeApiException;
use parallelogram\cache\edge\EdgeApiInterface;

use function array_intersect;

/**
 * An edge API that records what it was asked to purge, and can refuse.
 *
 * @internal
 */
final class RecordingEdgeApi implements EdgeApiInterface
{
    /**
     * @var list<list<string>>
     */
    public array $tags = [];

    /**
     * @var list<list<string>>
     */
    public array $urls = [];

    /**
     * @param list<string> $rejectedUrls  URLs the edge refuses outright, and with them any batch holding one.
     * @param list<string> $failingUrls   URLs whose purge fails for a reason that may pass.
     */
    public function __construct(
        private readonly ?string $problem = null,
        private readonly ?EdgeApiException $failure = null,
        private readonly array $rejectedUrls = [],
        private readonly array $failingUrls = [],
    ) {}

    #[Override]
    public function problem(): ?string
    {
        return $this->problem;
    }

    #[Override]
    public function purgeTags(array $tags): void
    {
        $this->refuse();
        $this->tags[] = $tags;
    }

    #[Override]
    public function purgeUrls(array $urls): void
    {
        $this->refuse();

        if ([] !== array_intersect($urls, $this->rejectedUrls)) {
            throw new EdgeApiException('Cloudflare answered 403.', rejected: true);
        }

        if ([] !== array_intersect($urls, $this->failingUrls)) {
            throw new EdgeApiException('Cloudflare answered 500.');
        }

        $this->urls[] = $urls;
    }

    /**
     * @throws EdgeApiException The failure it was given.
     */
    private function refuse(): void
    {
        if (null !== $this->failure) {
            throw $this->failure;
        }
    }
}
