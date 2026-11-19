<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use DateTimeImmutable;
use Override;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\index\PageAgesInterface;
use parallelogram\cache\index\PageIndexInterface;

use function array_intersect;
use function min;

/**
 * An in-memory page index for unit tests. Pages are recorded at a fixed
 * time unless {@see recordAt()} says otherwise.
 *
 * @internal
 */
final class InMemoryPageIndex implements PageIndexInterface, PageAgesInterface
{
    /**
     * @var array<string, DateTimeImmutable>
     */
    private array $created = [];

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
        $this->created = [];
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
    public function olderThan(DateTimeImmutable $before): array
    {
        return $this->matching(fn(CachedPage $page): bool => ($this->created[$page->path] ?? $before) < $before);
    }

    #[Override]
    public function oldest(): ?DateTimeImmutable
    {
        return [] === $this->created ? null : min($this->created);
    }

    #[Override]
    public function record(CachedPage $page, array $tags): void
    {
        $this->recordAt($page, $tags, new DateTimeImmutable('2026-01-01 00:00:00'));
    }

    /**
     * @param list<string> $tags
     */
    public function recordAt(CachedPage $page, array $tags, DateTimeImmutable $at): void
    {
        $this->records[$page->path] = [$page, $tags];
        $this->created[$page->path] = $at;
    }

    #[Override]
    public function remove(array $pages): void
    {
        foreach ($pages as $page) {
            unset($this->records[$page->path], $this->created[$page->path]);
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
