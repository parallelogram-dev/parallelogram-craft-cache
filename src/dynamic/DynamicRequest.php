<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use function array_filter;
use function array_map;
use function array_slice;
use function array_unique;
use function array_values;
use function explode;
use function implode;
use function is_array;
use function is_string;

/**
 * What a visitor's page asked the dynamic endpoint for: the CSRF token, and
 * fragments by name. Badly formed names are dropped, and at most
 * {@see LIMIT} fragments are kept.
 *
 * @internal
 */
final readonly class DynamicRequest
{
    public const int LIMIT = 20;

    /**
     * @param list<string> $fragments
     */
    public function __construct(
        public array $fragments,
        public bool $csrf,
    ) {}

    /**
     * @param mixed $fragments `fragments` from the query string: a comma-separated list, or an array of names.
     * @param mixed $csrf      `csrf` from the query string: `1` asks for the token.
     */
    public static function fromQuery(mixed $fragments, mixed $csrf): self
    {
        return new self(
            array_slice(
                array_values(array_unique(array_filter(self::names($fragments), FragmentName::isValid(...)))),
                offset: 0,
                length: self::LIMIT,
            ),
            '1' === $csrf,
        );
    }

    /**
     * @return list<string>
     */
    private static function names(mixed $fragments): array
    {
        $list = match (true) {
            is_array($fragments)  => implode(',', array_filter($fragments, is_string(...))),
            is_string($fragments) => $fragments,
            default               => '',
        };

        return array_map(trim(...), explode(',', $list));
    }
}
