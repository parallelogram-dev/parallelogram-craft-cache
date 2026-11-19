<?php

declare(strict_types=1);

namespace parallelogram\cache\store;

use function str_contains;
use function str_replace;

/**
 * The build stamp each cached file carries (an HTML comment at the end), so
 * a file from an earlier deploy can be recognised and left unserved.
 *
 * @api
 */
final readonly class Stamp
{
    public string $value;

    public function __construct(string $value)
    {
        $this->value = str_replace(
            search: '--',
            replace: '-',
            subject: $value,
        );
    }

    public function isOn(string $html): bool
    {
        return str_contains($html, $this->mark());
    }

    public function mark(): string
    {
        return "<!-- Cached by Parallelogram Cache, build {$this->value} -->";
    }
}
