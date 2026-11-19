<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

use Closure;

/**
 * Warms URLs one at a time. A URL that fails doesn't stop the rest.
 *
 * @api
 */
final readonly class Warmer
{
    public function __construct(
        private PageRendererInterface $renderer,
    ) {}

    /**
     * Warms one URL. Only absolute http and https URLs can be rendered, since
     * the request needs a scheme and host to pick the site and cache path.
     */
    public function one(string $url): WarmOutcome
    {
        return RenderRequest::accepts($url)
            ? $this->renderer->render($url)
            : WarmOutcome::failed($url, detail: "It isn't an absolute http or https URL.");
    }

    /**
     * @param iterable<string>                $urls
     * @param Closure(WarmOutcome): void|null $each Called after each URL.
     */
    public function warm(iterable $urls, ?Closure $each = null): WarmTally
    {
        $tally = new WarmTally();

        foreach ($urls as $url) {
            $outcome = $this->one($url);
            $tally->add($outcome);

            if (null !== $each) {
                $each($outcome);
            }
        }

        return $tally;
    }
}
