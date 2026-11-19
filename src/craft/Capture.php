<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use parallelogram\cache\capture\CacheHeader;
use parallelogram\cache\capture\PlannedPage;
use parallelogram\cache\dynamic\PageWarnings;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\index\PageIndexInterface;
use parallelogram\cache\index\TagKey;
use parallelogram\cache\store\PageFilesInterface;
use parallelogram\cache\store\Stamp;
use parallelogram\cache\store\StorageException;
use parallelogram\craftkit\cache\TagCollectorInterface;
use Random\RandomException;
use yii\web\Response;

use function is_string;
use function str_starts_with;
use function strtolower;

/**
 * Stores the page a request renders, with the cache tags it used.
 *
 * Collecting starts before Craft routes the request, so the matched element,
 * every element query and every cached fragment replayed from
 * `{% cache %}` (or another plugin's tagged cache) adds its tags.
 *
 * @internal
 */
final class Capture
{
    private ?PlannedPage $page = null;

    private int $siteId = 0;

    /**
     * @var list<string>|null
     */
    private ?array $stored = null;

    public function __construct(
        private readonly TagCollectorInterface $collector,
        private readonly PageFilesInterface $files,
        private readonly PageIndexInterface $index,
        private readonly Stamp $stamp,
        private readonly PageWarnings $warnings,
    ) {}

    private static function isHtml(Response $response): bool
    {
        $type = $response->getHeaders()->get('content-type');

        return is_string($type) && str_starts_with(strtolower($type), 'text/html');
    }

    public function begin(PlannedPage $page, int $siteId): void
    {
        $this->collector->start();
        $this->page   = $page;
        $this->siteId = $siteId;
        $this->stored = null;
    }

    /**
     * Stores the prepared response when it's a successful HTML page, and
     * marks it as a cache miss.
     *
     * @return bool Whether the page was stored.
     *
     * @throws StorageException When the file can't be written.
     * @throws RandomException When no temporary file name can be made.
     */
    public function finish(Response $response): bool
    {
        $page = $this->page;

        if (null === $page) {
            return false;
        }

        $this->page = null;
        $tags       = $this->collector->stop()->tags;
        $html       = $response->content;

        if (200 !== $response->getStatusCode() || ! self::isHtml($response) || ! is_string($html) || '' === $html) {
            return false;
        }

        $this->warnings->check($page->url, $html);
        $this->files->write($page->path, $html . $this->stamp->mark());
        $this->index->record(new CachedPage($page->path, $page->url, $this->siteId), $tags);
        $response->getHeaders()->set(CacheHeader::NAME, value: CacheHeader::MISS);
        $this->stored = TagKey::ofAll($tags);

        return true;
    }

    public function isCapturing(): bool
    {
        return null !== $this->page;
    }

    /**
     * The tags of the page this request stored, as the index stores them, or
     * null when it stored none.
     *
     * @return list<string>|null
     */
    public function storedTags(): ?array
    {
        return $this->stored;
    }
}
