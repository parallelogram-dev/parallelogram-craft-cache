<?php

declare(strict_types=1);

namespace parallelogram\cache\twig;

use Override;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

/**
 * Adds the `pCache` global to Twig.
 *
 * @internal
 */
final class PCacheExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly PCacheVariable $variable,
    ) {}

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function getGlobals(): array
    {
        return ['pCache' => $this->variable];
    }
}
