<?php

declare(strict_types=1);

namespace parallelogram\cache\models;

use parallelogram\cache\capture\UriPattern;
use parallelogram\cache\capture\UriPatternKind;
use parallelogram\cache\support\Row;

use function array_filter;
use function array_map;
use function array_values;
use function explode;
use function in_array;
use function is_array;
use function preg_match;
use function str_contains;
use function trim;

/**
 * Reads and checks the values in {@see Settings}.
 *
 * @internal
 */
final class SettingsChecks
{
    /**
     * The problem with a cache folder, if any.
     */
    public static function folderError(string $folder): ?string
    {
        $isUnsafe =
            '' === $folder
            || str_contains($folder, '..')
            || in_array($folder, ['cpresources', 'index.php'], strict: true)
            || 1 !== preg_match('#^[A-Za-z0-9_./-]+$#', $folder);

        return $isUnsafe ? 'Use a folder inside the web root, such as cache/p-cache.' : null;
    }

    /**
     * A comma-separated string or a list, as a list of non-empty names.
     *
     * @param list<string>|string $value
     *
     * @return list<string>
     */
    public static function names(array|string $value): array
    {
        $names = is_array($value) ? $value : explode(',', $value);

        return array_values(array_filter(array_map(trim(...), $names), static fn(string $name): bool => '' !== $name));
    }

    /**
     * @param list<string> $names
     *
     * @return list<string>
     */
    public static function paramErrors(array $names): array
    {
        $invalid = array_filter(
            $names,
            static fn(string $name): bool => 1 !== preg_match('/^[A-Za-z0-9_.\-\[\]]+\*?$/', $name),
        );

        return array_values(array_map(
            static fn(string $name): string => "“{$name}” isn't a query parameter name.",
            $invalid,
        ));
    }

    /**
     * @param list<array<array-key, mixed>> $rows
     *
     * @return list<string>
     */
    public static function patternErrors(array $rows): array
    {
        $invalid = array_filter(
            self::patterns($rows),
            static fn(UriPattern $pattern): bool => ! UriPattern::compiles($pattern->pattern, $pattern->kind),
        );

        return array_values(array_map(
            static fn(UriPattern $pattern): string => UriPatternKind::Regex === $pattern->kind
                ? "“{$pattern->pattern}” isn't a valid regular expression."
                : "“{$pattern->pattern}” isn't a valid page address.",
            $invalid,
        ));
    }

    /**
     * The URI patterns in settings rows (`siteUid`, `pattern`, `kind`),
     * skipping empty ones. Rows without a kind, as Blitz imported them, are
     * regular expressions.
     *
     * @param list<array<array-key, mixed>> $rows
     *
     * @return list<UriPattern>
     */
    public static function patterns(array $rows): array
    {
        $patterns = [];

        foreach ($rows as $row) {
            $pattern = trim(Row::string($row, key: 'pattern'));
            $siteUid = Row::string($row, key: 'siteUid');

            if ('' === $pattern) {
                continue;
            }

            $kind       = UriPatternKind::tryFrom(Row::string($row, key: 'kind')) ?? UriPatternKind::Regex;
            $patterns[] = new UriPattern($pattern, $siteUid, $kind);
        }

        return $patterns;
    }
}
