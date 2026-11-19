<?php

declare(strict_types=1);

namespace parallelogram\cache\index;

use function array_keys;
use function sha1;
use function strlen;

/**
 * How a tag is stored: as itself, or as a hash when it's longer than the
 * column allows (Craft builds tags from class names, so they can be long).
 *
 * @api
 */
final class TagKey
{
    public const int MAX_LENGTH = 255;

    public static function of(string $tag): string
    {
        return strlen($tag) <= self::MAX_LENGTH ? $tag : 'sha1:' . sha1($tag);
    }

    /**
     * @param list<string> $tags
     *
     * @return list<string>
     */
    public static function ofAll(array $tags): array
    {
        $keys = [];

        foreach ($tags as $tag) {
            $keys[self::of($tag)] = true;
        }

        return array_keys($keys);
    }
}
