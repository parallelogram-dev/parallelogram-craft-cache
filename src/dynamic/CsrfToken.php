<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

/**
 * The CSRF token a visitor's forms need: the field name and its value.
 *
 * @internal
 */
final readonly class CsrfToken
{
    public function __construct(
        public string $name,
        public string $value,
    ) {}
}
