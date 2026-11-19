<?php

declare(strict_types=1);

namespace parallelogram\cache\craft;

use craft\helpers\App;
use craft\services\ProjectConfig;
use parallelogram\cache\store\Stamp;
use yii\base\Exception;

use function is_scalar;
use function trim;

/**
 * The current build stamp: the configured environment variable (`VERSION`
 * by default) when it has a value, otherwise when project config last
 * changed, so a deploy that applies config still invalidates old files.
 *
 * @internal
 */
final class Stamps
{
    /**
     * @throws Exception When project config can't be read.
     */
    public static function current(string $variable, ProjectConfig $projectConfig): Stamp
    {
        $value = '' === $variable ? '' : self::text(App::env($variable));

        if ('' !== $value) {
            return new Stamp($value);
        }

        $changed = self::text($projectConfig->get('dateModified'));

        return new Stamp('' === $changed ? 'none' : "config-{$changed}");
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
