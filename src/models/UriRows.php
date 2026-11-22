<?php

declare(strict_types=1);

namespace parallelogram\cache\models;

use parallelogram\cache\capture\UriPatternKind;
use parallelogram\cache\support\Row;

use function array_filter;
use function array_key_exists;
use function is_array;

/**
 * URI pattern rows as the settings form posts them: a list for each kind
 * under a `form` marker, so a kind with no rows left still empties.
 *
 * @internal
 */
final class UriRows
{
    /**
     * The posted lists as one list of rows with their kind. Anything that
     * isn't a posted form, such as rows from project config, is left as it is.
     */
    public static function fromForm(mixed $value): mixed
    {
        if (! is_array($value) || ! array_key_exists('form', $value)) {
            return $value;
        }

        $rows = [];

        foreach (UriPatternKind::cases() as $kind) {
            foreach (self::posted($value, $kind) as $row) {
                $rows[] = [
                    'siteUid' => Row::string($row, key: 'siteUid'),
                    'pattern' => Row::string($row, key: 'pattern'),
                    'kind'    => $kind->value,
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array<array-key, array<array-key, mixed>>
     */
    private static function arrays(mixed $list): array
    {
        return is_array($list) ? array_filter($list, is_array(...)) : [];
    }

    /**
     * @param array<array-key, mixed> $form
     *
     * @return array<array-key, array<array-key, mixed>>
     */
    private static function posted(array $form, UriPatternKind $kind): array
    {
        return self::arrays($form[$kind->value] ?? null);
    }
}
