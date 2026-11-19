<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\edge\EdgePurge;
use parallelogram\cache\edge\PendingPurgesInterface;
use yii\db\Exception;

use function array_keys;
use function array_slice;

/**
 * Edge purges waiting in memory, or a list that can't be written when given
 * an error to throw.
 *
 * @internal
 */
final class InMemoryPendingPurges implements PendingPurgesInterface
{
    /**
     * @var array<string, true>
     */
    private array $tags = [];

    /**
     * @var array<string, true>
     */
    private array $urls = [];

    public function __construct(
        private readonly ?Exception $failure = null,
    ) {}

    /**
     * @throws Exception The failure it was given.
     */
    #[Override]
    public function add(EdgePurge $purge): void
    {
        if (null !== $this->failure) {
            throw $this->failure;
        }

        foreach ($purge->tags as $tag) {
            $this->tags[$tag] = true;
        }

        foreach ($purge->urls as $url) {
            $this->urls[$url] = true;
        }
    }

    #[Override]
    public function done(EdgePurge $purge): void
    {
        foreach ($purge->tags as $tag) {
            unset($this->tags[$tag]);
        }

        foreach ($purge->urls as $url) {
            unset($this->urls[$url]);
        }
    }

    #[Override]
    public function peek(int $limit): EdgePurge
    {
        return new EdgePurge(
            array_slice(array_keys($this->tags), offset: 0, length: $limit),
            array_slice(array_keys($this->urls), offset: 0, length: $limit),
        );
    }
}
