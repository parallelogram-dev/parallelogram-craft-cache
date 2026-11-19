<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

use InvalidArgumentException;

/**
 * The fragments a site has registered, by name.
 *
 * @internal
 */
final readonly class FragmentRegistry
{
    /**
     * @param array<string, Fragment> $fragments
     */
    private function __construct(
        private array $fragments,
    ) {}

    /**
     * @param array<array-key, Fragment> $fragments As registered: fragments keyed by name.
     *
     * @throws InvalidArgumentException When a name breaks the rules.
     */
    public static function of(array $fragments): self
    {
        $checked = [];

        foreach ($fragments as $name => $fragment) {
            $checked[FragmentName::check((string) $name)] = $fragment;
        }

        return new self($checked);
    }

    public function get(string $name): ?Fragment
    {
        return $this->fragments[$name] ?? null;
    }
}
