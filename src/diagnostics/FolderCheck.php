<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * Whether caching is on and its folder can be written.
 *
 * @api
 */
final class FolderCheck
{
    public static function of(FolderState $state, string $folder): Check
    {
        $title = 'Cache folder';

        if (FolderState::Off === $state) {
            return new Check($title, CheckStatus::Info, 'Caching is turned off in the settings, so nothing is cached.');
        }

        return FolderState::Writable === $state
            ? new Check($title, CheckStatus::Ok, "Pages are written to {$folder}.")
            : new Check(
                $title,
                CheckStatus::Error,
                "{$folder} can't be written by PHP, so no page can be cached. Check its owner and permissions.",
            );
    }
}
