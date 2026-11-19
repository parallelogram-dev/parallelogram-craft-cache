<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use parallelogram\cache\capture\PlannedPage;
use parallelogram\cache\edge\EdgePolicy;
use parallelogram\cache\index\PageTagsInterface;
use yii\web\Response;

use function is_string;
use function str_starts_with;
use function strtolower;

/**
 * Sets the edge-caching headers on a site request's response as it's
 * prepared: public with the page's tags when the page was just cached or
 * is a cached page PHP is sending, private for every other HTML response
 * (other pages, and every page for visitors with the bypass cookie).
 *
 * Responses that aren't HTML, such as images or JSON, keep their own
 * headers.
 *
 * @internal
 */
final readonly class EdgeResponses
{
    public function __construct(
        private EdgePolicy $policy,
        private Capture $capture,
        private PageTagsInterface $tags,
        private int $siteId,
        private ?PlannedPage $served = null,
    ) {}

    private static function isHtml(Response $response): bool
    {
        $type = $response->getHeaders()->get('content-type');

        return is_string($type) && str_starts_with(strtolower($type), 'text/html');
    }

    public function prepare(Response $response): void
    {
        $stored  = $this->capture->storedTags();
        $headers = match (true) {
            null !== $stored          => $this->policy->cacheable($this->siteId, $stored),
            ! self::isHtml($response) => [],
            null !== $this->served    => $this->policy->cacheable(
                $this->siteId,
                $this->tags->tagsFor($this->served->path),
            ),
            default                   => $this->policy->private(),
        };

        foreach ($headers as $name => $value) {
            $response->getHeaders()->set($name, $value);
        }
    }
}
