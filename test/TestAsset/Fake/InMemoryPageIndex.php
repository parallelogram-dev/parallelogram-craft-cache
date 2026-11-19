<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\index\PageIndexInterface;

use function array_intersect;

/**
 * An in-memory page index for unit tests.
 *
 * @internal
 */
final class InMemoryPageIndex implements PageIndexInterface
{
    /**
     * @var array<string, array{CachedPage, list<string>}>
     */
    private array $records = [];

    #[Override]
    public function all(): array
    {
        return $this->matching(static fn(): bool => true);
    }

    #[Override]
    public function clear(): void
    {
        $this->records = [];
    }

    #[Override]
    public function forSite(int $siteId): array
    {
        return $this->matching(static fn(CachedPage $page): bool => $page->siteId === $siteId);
    }

    #[Override]
    public function forTags(array $tags): array
    {
        return $this->matching(
            /** @param list<string> $pageTags */
            static fn(CachedPage $page, array $pageTags): bool => (
                '' !== $page->path
                && [] !== array_intersect(
                    $pageTags,
                    $tags,
                )
            ),
        );
    }

    #[Override]
    public function record(CachedPage $page, array $tags): void
    {
        $this->records[$page->path] = [$page, $tags];
    }

    #[Override]
    public function remove(array $pages): void
    {
        foreach ($pages as $page) {
            unset($this->records[$page->path]);
        }
    }

    /**
     * @param callable(CachedPage, list<string>): bool $test
     *
     * @return list<CachedPage>
     */
    private function matching(callable $test): array
    {
        $pages = [];

        foreach ($this->records as [$page, $tags]) {
            if (! $test($page, $tags)) {
                continue;
            }

            $pages[] = $page;
        }

        return $pages;
    }
}
