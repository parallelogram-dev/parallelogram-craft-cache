<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * Pages that recorded no element at all while they rendered. Saving an
 * entry never purges them; only global changes, deploys and the max age
 * do. That's right for pages with no CMS content, but on other pages it
 * usually means something cached its output where Craft couldn't see:
 * a cache block or plugin cache built without element tags, or content
 * loaded outside an element query.
 *
 * @api
 */
final class UntaggedCheck
{
    /**
     * @param list<string> $sample Some of their URLs.
     */
    public static function of(int $untagged, array $sample): Check
    {
        $title = 'Pages without element tags';

        return 0 === $untagged
            ? new Check($title, CheckStatus::Ok, 'Every cached page recorded the elements it showed.')
            : new Check(
                $title,
                CheckStatus::Warning,
                "{$untagged} cached page(s) recorded no elements, so saving an entry never purges them; only global "
                    . 'changes, deploys and the max age do. If they show CMS content, check how it is loaded or cached.',
                $sample,
            );
    }
}
