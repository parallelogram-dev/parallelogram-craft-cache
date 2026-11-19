<?php

declare(strict_types=1);

namespace parallelogram\cache\dynamic;

/**
 * How a fragment fills its placeholder: as HTML, or as a plain value shown
 * as text.
 *
 * @api
 */
enum FragmentKind: string
{
    case Html  = 'html';
    case Value = 'value';
}
