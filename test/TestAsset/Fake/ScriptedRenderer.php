<?php

declare(strict_types=1);

namespace parallelogram\cache\test\TestAsset\Fake;

use Override;
use parallelogram\cache\warm\PageRendererInterface;
use parallelogram\cache\warm\WarmOutcome;

/**
 * Answers each URL with the outcome it was given for it (cached by default),
 * and remembers which URLs it rendered.
 *
 * @internal
 */
final class ScriptedRenderer implements PageRendererInterface
{
    /**
     * @var list<string>
     */
    private array $rendered = [];

    /**
     * @param array<string, WarmOutcome> $outcomes
     */
    public function __construct(
        private readonly array $outcomes = [],
    ) {}

    #[Override]
    public function render(string $url): WarmOutcome
    {
        $this->rendered[] = $url;

        return $this->outcomes[$url] ?? WarmOutcome::cached($url);
    }

    /**
     * @return list<string>
     */
    public function rendered(): array
    {
        return $this->rendered;
    }
}
