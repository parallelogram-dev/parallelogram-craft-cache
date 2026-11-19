<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\warm\PendingUrlsInterface;
use yii\db\Exception;

use function array_keys;
use function array_slice;
use function count;

/**
 * Waiting URLs kept in memory, or a list that can't be written when given
 * an error to throw.
 *
 * @internal
 */
final class InMemoryPendingUrls implements PendingUrlsInterface
{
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
    public function add(array $urls): void
    {
        if (null !== $this->failure) {
            throw $this->failure;
        }

        foreach ($urls as $url) {
            $this->urls[$url] = true;
        }
    }

    #[Override]
    public function count(): int
    {
        return count($this->urls);
    }

    #[Override]
    public function take(int $limit): array
    {
        $urls       = array_slice(array_keys($this->urls), offset: 0, length: $limit);
        $this->urls = array_slice($this->urls, offset: $limit, preserve_keys: true);

        return $urls;
    }
}
