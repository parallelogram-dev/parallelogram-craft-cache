<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\db\Query;
use Override;
use parallelogram\cache\index\PageTagsInterface;

use function array_map;
use function array_values;
use function sha1;
use function strval;

use const SORT_ASC;

/**
 * Reads a cached page's tags back from the page index's tables.
 *
 * @internal
 */
final readonly class DbPageTags implements PageTagsInterface
{
    #[Override]
    public function tagsFor(string $path): array
    {
        return array_values(array_map(
            strval(...),
            (new Query())->select(['t.tag'])
                ->from(['t' => DbPageIndex::TAGS])
                ->innerJoin(['p' => DbPageIndex::PAGES], on: '[[p.id]] = [[t.pageId]]')
                ->where(['p.pathHash' => sha1($path)])
                ->orderBy(['t.tag' => SORT_ASC])
                ->column(),
        ));
    }
}
