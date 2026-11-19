<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\edge\EdgeApiException;
use parallelogram\cache\edge\EdgeApiInterface;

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

    public function __construct(
        private readonly ?string $problem = null,
        private readonly ?EdgeApiException $failure = null,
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
