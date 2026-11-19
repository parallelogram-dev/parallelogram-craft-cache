<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

use parallelogram\cache\support\Lists;

use function array_filter;
use function http_build_query;
use function in_array;
use function is_string;
use function ksort;
use function str_ends_with;
use function str_starts_with;
use function substr;

use const ARRAY_FILTER_USE_KEY;
use const PHP_QUERY_RFC3986;

/**
 * Sorts query parameters into those that are ignored (tracking parameters,
 * which still get the base page), those that are allowlisted (cached as
 * their own variant) and anything else (not cached at all).
 *
 * An ignored name ending in `*` matches by prefix, so `utm_*` covers every
 * `utm_` parameter.
 *
 * @api
 */
final readonly class QueryRules
{
    /**
     * @param list<string> $allowed
     * @param list<string> $ignored
     */
    public function __construct(
        public array $allowed = ['page'],
        public array $ignored = ['utm_*', 'gclid', 'fbclid'],
    ) {}

    /**
     * @param array<array-key, mixed> $query
     */
    public function decide(array $query): QueryDecision
    {
        $kept = array_filter(
            $query,
            fn(int|string $name): bool => ! $this->isIgnored((string) $name),
            ARRAY_FILTER_USE_KEY,
        );

        if ([] === $kept) {
            return new QueryDecision(QueryKind::Base);
        }

        if (Lists::any($kept, fn(mixed $value, int|string $name): bool => ! $this->isAllowed((string) $name, $value))) {
            return new QueryDecision(QueryKind::Bypass);
        }

        ksort($kept);

        return new QueryDecision(QueryKind::Variant, http_build_query($kept, encoding_type: PHP_QUERY_RFC3986));
    }

    private function isAllowed(string $name, mixed $value): bool
    {
        return is_string($value) && in_array($name, $this->allowed, strict: true);
    }

    private function isIgnored(string $name): bool
    {
        return Lists::any(
            $this->ignored,
            static fn(string $pattern): bool => str_ends_with($pattern, '*')
                ? str_starts_with($name, substr($pattern, offset: 0, length: -1))
                : $name === $pattern,
        );
    }
}
