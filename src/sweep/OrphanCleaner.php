<?php

declare(strict_types=1);

namespace parallelogram\cache\sweep;

use DateInterval;
use DateTimeImmutable;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\index\PageIndexInterface;
use parallelogram\cache\store\FileScanInterface;
use parallelogram\cache\store\PageFilesInterface;
use parallelogram\cache\store\StorageException;

use function array_diff;
use function array_map;
use function array_values;
use function count;

/**
 * Brings the page index and the cache folder back into line: rows whose
 * file has gone are dropped, and files no row lists (left when a site was
 * deleted, or by a failed purge) are deleted so nginx stops serving them.
 *
 * @api
 */
final readonly class OrphanCleaner
{
    /**
     * Temporary files younger than this may still be being written.
     */
    private const string TEMPORARY_AGE = 'PT1H';

    public function __construct(
        private PageIndexInterface $index,
        private PageFilesInterface $files,
        private FileScanInterface $scan,
    ) {}

    /**
     * @throws StorageException
     */
    public function clean(DateTimeImmutable $now): OrphanResult
    {
        $pages   = $this->index->all();
        $missing = [];

        foreach ($pages as $page) {
            if ($this->scan->exists($page->path)) {
                continue;
            }

            $missing[] = $page;
        }

        if ([] !== $missing) {
            $this->index->remove($missing);
        }

        $listed = array_map(static fn(CachedPage $page): string => $page->path, $pages);
        $strays = array_values(array_diff($this->scan->pagePaths(), $listed));

        foreach ($strays as $path) {
            $this->files->delete($path);
        }

        return new OrphanResult(
            count($missing),
            count($strays),
            $this->scan->deleteTemporaries($now->sub(new DateInterval(self::TEMPORARY_AGE))),
        );
    }
}
