<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

/**
 * Renders a page as a visitor's request would, so that it's cached if it can
 * be. Never throws for one URL: problems come back as a failed outcome.
 *
 * @api
 */
interface PageRendererInterface
{
    public function render(string $url): WarmOutcome;
}
