<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\base\Batchable;
use Override;

use function array_slice;
use function count;

/**
 * A fixed list of URLs, handed to Craft's batched jobs a slice at a time.
 *
 * @internal
 */
final readonly class UrlBatch implements Batchable
{
    /**
     * @param list<string> $urls
     */
    public function __construct(
        private array $urls,
    ) {}

    #[Override]
    public function count(): int
    {
        return count($this->urls);
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function getSlice(int $offset, int $limit): iterable
    {
        return array_slice($this->urls, $offset, $limit);
    }
}
