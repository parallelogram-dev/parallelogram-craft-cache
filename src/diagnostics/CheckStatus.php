<?php

declare(strict_types=1);

namespace parallelogram\cache\diagnostics;

/**
 * How a diagnostics check came out.
 *
 * @api
 */
enum CheckStatus: string
{
    case Error   = 'error';
    case Info    = 'info';
    case Ok      = 'ok';
    case Warning = 'warning';
}
