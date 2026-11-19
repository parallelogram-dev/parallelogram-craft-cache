<?php

declare(strict_types=1);

namespace parallelogram\cache\capture;

/**
 * What a request's query string means for caching.
 *
 * @api
 */
enum QueryKind
{
    /**
     * No query string, or only parameters that are ignored (such as
     * `utm_source`): the page's base file serves it.
     */
    case Base;

    /**
     * Only allowlisted parameters: a separate file per combination.
     */
    case Variant;

    /**
     * Anything else: the request goes to Craft and nothing is stored.
     */
    case Bypass;
}
