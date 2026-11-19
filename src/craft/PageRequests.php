<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\models\Site;
use craft\web\Request;
use parallelogram\cache\capture\PagePlanner;
use parallelogram\cache\store\PageFilesInterface;
use parallelogram\cache\store\Stamp;
use yii\base\InvalidConfigException;

/**
 * Decides, as a request starts, whether to answer it from the cache (for
 * pages nginx can't serve itself, such as allowlisted query variants) or to
 * store what it renders.
 *
 * @internal
 */
final readonly class PageRequests
{
    public function __construct(
        private PagePlanner $planner,
        private PageFilesInterface $files,
        private Stamp $stamp,
        private Capture $capture,
        private string $bypassCookie,
    ) {}

    /**
     * @return string|null The cached HTML to send, when there's a current file for the request.
     *
     * @throws InvalidConfigException When the request's path can't be read.
     */
    public function start(Request $request, Site $site): ?string
    {
        $kind = RequestReader::kind($request, $this->bypassCookie);

        if (! $kind->canServe()) {
            return null;
        }

        $page = $this->planner->plan(RequestReader::location($request), (string) $site->uid);

        if (null === $page) {
            return null;
        }

        $html = $this->files->read($page->path);

        if (null !== $html && $this->stamp->isOn($html)) {
            return $html;
        }

        if ($kind->canStore()) {
            $this->capture->begin($page, (int) $site->id);
        }

        return null;
    }
}
