<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

/**
 * The outcome of {@see QueryRules::decide()}: the kind of request, and for a
 * variant, its parameters as one normalised query string (sorted by name).
 *
 * @api
 */
final readonly class QueryDecision
{
    public function __construct(
        public QueryKind $kind,
        public string $query = '',
    ) {}
}
