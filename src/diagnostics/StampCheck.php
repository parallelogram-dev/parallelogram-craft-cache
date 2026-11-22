<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * Whether the cache belongs to the build that's running: nginx can't read a
 * file's build stamp, so pages from an earlier deploy go on being served
 * until `p-cache/deploy` purges them.
 *
 * @api
 */
final class StampCheck
{
    /**
     * @param int $sampled How many cached files were read.
     * @param int $stale   How many of those carry another build's stamp.
     */
    public static function of(string $current, ?string $deployed, int $sampled, int $stale): Check
    {
        $title = 'Build stamp';

        if ($stale > 0 || (null !== $deployed && $deployed !== $current)) {
            return new Check(
                $title,
                CheckStatus::Error,
                "Pages from an earlier build are still cached ({$stale} of {$sampled} sampled), and nginx serves "
                    . "them as they are. Purge them as a deploy step (build {$current}).",
                action: CheckAction::deploy(),
            );
        }

        return null === $deployed
            ? new Check(
                $title,
                CheckStatus::Warning,
                "The deploy purge has never run here. Run it as a deploy step, so a new build (now {$current}) "
                    . 'purges the pages of the last one.',
                action: CheckAction::deploy(),
            )
            : new Check($title, CheckStatus::Ok, "Cached pages belong to build {$current}.");
    }
}
