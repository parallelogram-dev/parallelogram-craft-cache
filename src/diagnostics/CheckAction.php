<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * What fixes a diagnostics warning from the control panel: a button that
 * runs a control panel action, with the command that does the same on the
 * server shown in small print.
 *
 * @api
 */
final readonly class CheckAction
{
    public function __construct(
        public string $label,
        public string $route,
        public string $command,
    ) {}

    public static function deploy(): self
    {
        return new self('Purge for this build now', 'p-cache/utility/deploy', 'php craft p-cache/deploy');
    }

    public static function sweep(): self
    {
        return new self('Run the sweep now', 'p-cache/utility/sweep', 'php craft p-cache/sweep');
    }
}
